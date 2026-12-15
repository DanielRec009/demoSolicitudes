<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Contacto;
use App\Models\Solicitud;
use Illuminate\Support\Facades\DB;

/**
 * Flujo completo: recibe una solicitud, la analiza con IA,
 * crea o actualiza el contacto en el CRM y registra la solicitud
 * asignada al área correcta.
 */
class ProcesadorSolicitudes
{
    public function __construct(private ClasificadorIA $clasificador) {}

    /**
     * @param  array{nombre:string,email:string,telefono?:?string,asunto?:?string,mensaje:string,canal?:string}  $entrada
     */
    public function procesar(array $entrada): Solicitud
    {
        $areas = Area::all();

        $analisis = $this->clasificador->analizar(
            $entrada['mensaje'],
            $entrada['asunto'] ?? null,
            $entrada['nombre'],
            $areas->mapWithKeys(fn (Area $a) => [$a->slug => "{$a->nombre}: {$a->descripcion}"])->all(),
        );

        return DB::transaction(function () use ($entrada, $analisis, $areas) {
            $contacto = Contacto::firstOrNew(['email' => strtolower($entrada['email'])]);
            $contacto->nombre = $entrada['nombre'];
            $contacto->telefono = $contacto->telefono ?: ($entrada['telefono'] ?? null) ?: $analisis['datos']['telefono'];
            $contacto->organizacion = $contacto->organizacion ?: $analisis['datos']['organizacion'];
            if (! $contacto->exists || $contacto->tipo === 'otro') {
                $contacto->tipo = $analisis['tipo_contacto'];
            }
            $contacto->save();

            return Solicitud::create([
                'contacto_id' => $contacto->id,
                'area_id' => $areas->firstWhere('slug', $analisis['area'])?->id,
                'canal' => $entrada['canal'] ?? 'formulario',
                'asunto' => $entrada['asunto'] ?? null,
                'mensaje' => $entrada['mensaje'],
                'resumen' => $analisis['resumen'],
                'tipo_contacto' => $analisis['tipo_contacto'],
                'prioridad' => $analisis['prioridad'],
                'sentimiento' => $analisis['sentimiento'],
                'datos_extraidos' => $analisis['datos'],
                'borrador_respuesta' => $analisis['borrador_respuesta'],
                'procesado_por' => $analisis['procesado_por'],
                'estado' => 'nueva',
            ]);
        });
    }
}
