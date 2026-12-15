<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Analiza el texto de una solicitud y devuelve:
 * área, tipo de contacto, prioridad, sentimiento, resumen,
 * datos extraídos y un borrador de respuesta.
 *
 * Proveedor de IA configurable con IA_PROVEEDOR en .env:
 *   gemini    → Google Gemini (tiene nivel gratuito)
 *   ollama    → modelo local en tu PC, gratis y sin internet
 *   anthropic → Claude
 *   reglas    → sin IA, clasificador por palabras clave
 *
 * Si la IA falla por cualquier motivo, se usan las reglas como respaldo.
 */
class ClasificadorIA
{
    private const TIPOS = ['donante', 'voluntario', 'beneficiario', 'aliado', 'otro'];
    private const PRIORIDADES = ['alta', 'media', 'baja'];
    private const SENTIMIENTOS = ['positivo', 'neutral', 'negativo'];

    /** Si la IA ya falló en este proceso, no se vuelve a esperar por ella. */
    private static bool $iaNoDisponible = false;

    /**
     * @param  array<string, string>  $areas  slug => descripción del área
     */
    public function analizar(string $mensaje, ?string $asunto, string $nombre, array $areas): array
    {
        $proveedor = $this->proveedor();

        if ($proveedor !== 'reglas' && ! self::$iaNoDisponible) {
            try {
                [$system, $usuario] = $this->prompt($mensaje, $asunto, $nombre, $areas);

                $texto = match ($proveedor) {
                    'gemini' => $this->conGemini($system, $usuario),
                    'ollama' => $this->conOllama($system, $usuario),
                    'anthropic' => $this->conClaude($system, $usuario),
                };

                return $this->normalizar($this->extraerJson($texto), array_keys($areas), 'ia');
            } catch (Throwable $e) {
                self::$iaNoDisponible = true;
                Log::warning("Falló el análisis con IA ({$proveedor}), se usan reglas.", ['error' => $e->getMessage()]);
            }
        }

        return $this->conReglas($mensaje, $asunto, $nombre, $areas);
    }

    /** Proveedor activo. Si no se indica, usa el primero que tenga clave. */
    public function proveedor(): string
    {
        $elegido = strtolower((string) config('services.ia.proveedor'));

        if (in_array($elegido, ['gemini', 'anthropic'], true)) {
            // Sin clave no se puede usar ese proveedor.
            return filled(config("services.{$elegido}.key")) ? $elegido : 'reglas';
        }

        if (in_array($elegido, ['ollama', 'reglas'], true)) {
            return $elegido;
        }

        return match (true) {
            filled(config('services.gemini.key')) => 'gemini',
            filled(config('services.anthropic.key')) => 'anthropic',
            default => 'reglas',
        };
    }

    /** Para pruebas: vuelve a habilitar la IA después de un fallo. */
    public static function reiniciar(): void
    {
        self::$iaNoDisponible = false;
    }

    public function nombreProveedor(): string
    {
        return match ($this->proveedor()) {
            'gemini' => 'Gemini',
            'ollama' => 'Ollama ('.config('services.ollama.model').')',
            'anthropic' => 'Claude',
            default => 'reglas',
        };
    }

    // ------------------------------------------------------------------
    //  Instrucciones para la IA (iguales para todos los proveedores)
    // ------------------------------------------------------------------

    private function prompt(string $mensaje, ?string $asunto, string $nombre, array $areas): array
    {
        $listaAreas = collect($areas)
            ->map(fn ($descripcion, $slug) => "- {$slug}: {$descripcion}")
            ->implode("\n");

        $system = <<<PROMPT
Eres el asistente de atención de una organización sin fines de lucro en El Salvador.
Tu trabajo es leer cada solicitud que llega y prepararla para el equipo.

Áreas disponibles (usa exactamente el slug):
{$listaAreas}

Responde SOLO con un objeto JSON válido, sin texto adicional, con esta forma:
{
  "area": "<slug del área más adecuada>",
  "tipo_contacto": "donante | voluntario | beneficiario | aliado | otro",
  "prioridad": "alta | media | baja",
  "sentimiento": "positivo | neutral | negativo",
  "resumen": "<una o dos oraciones con lo que la persona necesita>",
  "datos": {
    "telefono": "<o null>",
    "organizacion": "<o null>",
    "monto": "<monto mencionado, o null>",
    "fecha": "<fecha o plazo mencionado, o null>",
    "otras_solicitudes": ["<otros temas que también pide, si hay>"]
  },
  "borrador_respuesta": "<respuesta cordial en español, firmada por 'Equipo de Atención'>"
}

Criterios de prioridad:
- alta: quejas, urgencias, plazos cercanos, personas en situación vulnerable o donaciones grandes.
- media: solicitudes normales que requieren acción.
- baja: agradecimientos o consultas generales.
El borrador debe responder a TODO lo que la persona pide y no prometer nada que la organización no haya confirmado.
PROMPT;

        $usuario = "Nombre: {$nombre}\nAsunto: ".($asunto ?: '(sin asunto)')."\n\nMensaje:\n{$mensaje}";

        return [$system, $usuario];
    }

    // ------------------------------------------------------------------
    //  Proveedores
    // ------------------------------------------------------------------

    private function conGemini(string $system, string $usuario): string
    {
        $modelo = config('services.gemini.model');

        $respuesta = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->connectTimeout(10)
            ->timeout(25)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $usuario]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.3,
                ],
            ])
            ->throw()
            ->json();

        return collect($respuesta['candidates'][0]['content']['parts'] ?? [])
            ->pluck('text')
            ->implode('');
    }

    private function conOllama(string $system, string $usuario): string
    {
        $respuesta = Http::timeout(120)
            ->post(rtrim(config('services.ollama.url'), '/').'/api/chat', [
                'model' => config('services.ollama.model'),
                'stream' => false,
                'format' => 'json',
                'options' => ['temperature' => 0.3],
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $usuario],
                ],
            ])
            ->throw()
            ->json();

        return (string) ($respuesta['message']['content'] ?? '');
    }

    private function conClaude(string $system, string $usuario): string
    {
        $respuesta = Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])
            ->connectTimeout(10)
            ->timeout(25)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 1200,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $usuario]],
            ])
            ->throw()
            ->json();

        return collect($respuesta['content'] ?? [])
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');
    }

    private function extraerJson(string $texto): array
    {
        $inicio = strpos($texto, '{');
        $fin = strrpos($texto, '}');

        if ($inicio === false || $fin === false) {
            throw new \RuntimeException('La IA no devolvió JSON.');
        }

        $datos = json_decode(substr($texto, $inicio, $fin - $inicio + 1), true);

        if (! is_array($datos)) {
            throw new \RuntimeException('JSON inválido de la IA.');
        }

        return $datos;
    }

    /** Asegura que la respuesta tenga siempre valores válidos. */
    private function normalizar(array $d, array $slugs, string $origen): array
    {
        $datos = is_array($d['datos'] ?? null) ? $d['datos'] : [];

        return [
            'area' => in_array($d['area'] ?? null, $slugs, true) ? $d['area'] : 'atencion-general',
            'tipo_contacto' => in_array($d['tipo_contacto'] ?? null, self::TIPOS, true) ? $d['tipo_contacto'] : 'otro',
            'prioridad' => in_array($d['prioridad'] ?? null, self::PRIORIDADES, true) ? $d['prioridad'] : 'media',
            'sentimiento' => in_array($d['sentimiento'] ?? null, self::SENTIMIENTOS, true) ? $d['sentimiento'] : 'neutral',
            'resumen' => trim((string) ($d['resumen'] ?? '')),
            'datos' => [
                'telefono' => $datos['telefono'] ?? null,
                'organizacion' => $datos['organizacion'] ?? null,
                'monto' => $datos['monto'] ?? null,
                'fecha' => $datos['fecha'] ?? null,
                'otras_solicitudes' => array_values(array_filter((array) ($datos['otras_solicitudes'] ?? []))),
            ],
            'borrador_respuesta' => trim((string) ($d['borrador_respuesta'] ?? '')),
            'procesado_por' => $origen,
        ];
    }

    // ------------------------------------------------------------------
    //  Respaldo por reglas (sin internet ni clave)
    // ------------------------------------------------------------------

    private function conReglas(string $mensaje, ?string $asunto, string $nombre, array $areas): array
    {
        $texto = Str::lower(Str::ascii(($asunto ?? '').' '.$mensaje));

        $palabras = [
            'donaciones' => ['donar', 'donacion', 'donativo', 'aport', 'contribu', 'transferencia', 'patrocin', 'colaborar con'],
            'voluntariado' => ['voluntari', 'ayudar en', 'tiempo libre', 'servicio social', 'horas sociales'],
            'programas-sociales' => ['beca', 'beneficio', 'ayuda para', 'apoyo para mi', 'necesito', 'inscrib', 'programa', 'familia'],
            'alianzas' => ['alianza', 'convenio', 'empresa', 'responsabilidad social', 'rse', 'colaboracion institucional'],
        ];

        $puntajes = [];
        foreach ($palabras as $slug => $claves) {
            $puntajes[$slug] = collect($claves)->filter(fn ($c) => str_contains($texto, $c))->count();
        }
        arsort($puntajes);
        $ordenadas = array_keys(array_filter($puntajes));
        $area = $ordenadas[0] ?? 'atencion-general';

        $tipo = match ($area) {
            'donaciones' => 'donante',
            'voluntariado' => 'voluntario',
            'programas-sociales' => 'beneficiario',
            'alianzas' => 'aliado',
            default => 'otro',
        };

        $negativo = Str::contains($texto, ['queja', 'reclamo', 'molest', 'decepcion', 'no he recibido', 'nadie me', 'pesimo', 'mal servicio']);
        $positivo = Str::contains($texto, ['gracias', 'felicit', 'me encanta', 'admiro', 'excelente']);
        $urgente = Str::contains($texto, ['urgente', 'urgencia', 'emergencia', 'lo antes posible', 'hoy mismo', 'esta semana']);

        $sentimiento = $negativo ? 'negativo' : ($positivo ? 'positivo' : 'neutral');
        $prioridad = ($negativo || $urgente) ? 'alta' : ($positivo && $area === 'atencion-general' ? 'baja' : 'media');

        preg_match('/(\+?503[\s-]?)?\b[267]\d{3}[\s-]?\d{4}\b/', $mensaje, $tel);
        preg_match('/(\$|usd|us\$)\s?\d[\d,]*(?:\.\d{1,2})?/i', $mensaje, $monto);

        $otras = array_map(fn ($s) => 'Posible tema de '.str_replace('-', ' ', $s), array_slice($ordenadas, 1));

        $primerNombre = Str::of($nombre)->explode(' ')->first();
        $nombreArea = $areas[$area] ?? 'nuestro equipo';

        $borrador = "Hola {$primerNombre}:\n\n"
            ."Gracias por escribirnos. Recibimos tu mensaje y ya lo trasladamos al área correspondiente "
            ."(".Str::before($nombreArea, ':').").\n\n"
            .($negativo ? "Lamentamos los inconvenientes. Daremos seguimiento prioritario a tu caso.\n\n" : '')
            ."Una persona de nuestro equipo te contactará en un máximo de 2 días hábiles.\n\n"
            ."Saludos cordiales,\nEquipo de Atención";

        return $this->normalizar([
            'area' => $area,
            'tipo_contacto' => $tipo,
            'prioridad' => $prioridad,
            'sentimiento' => $sentimiento,
            'resumen' => Str::limit(trim(preg_replace('/\s+/', ' ', $mensaje)), 160),
            'datos' => [
                'telefono' => $tel[0] ?? null,
                'monto' => $monto[0] ?? null,
                'otras_solicitudes' => $otras,
            ],
            'borrador_respuesta' => $borrador,
        ], array_keys($areas), 'reglas');
    }
}
