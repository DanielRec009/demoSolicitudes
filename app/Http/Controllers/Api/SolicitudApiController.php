<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Solicitud;
use App\Services\ProcesadorSolicitudes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API REST para que otros sistemas (formularios web, n8n, Make,
 * un buzón de correo, el CRM institucional) envíen solicitudes.
 */
class SolicitudApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->verificarToken($request);

        $solicitudes = Solicitud::with(['contacto:id,nombre,email', 'area:id,nombre,slug'])
            ->latest()
            ->limit(min((int) $request->query('limite', 20), 100))
            ->get();

        return response()->json(['data' => $solicitudes]);
    }

    public function store(Request $request, ProcesadorSolicitudes $procesador): JsonResponse
    {
        $this->verificarToken($request);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'asunto' => ['nullable', 'string', 'max:160'],
            'mensaje' => ['required', 'string', 'min:10', 'max:5000'],
            'canal' => ['nullable', Rule::in(['api', 'correo', 'formulario'])],
        ]);

        $solicitud = $procesador->procesar($datos + ['canal' => $datos['canal'] ?? 'api']);
        $solicitud->load(['contacto:id,nombre,email,tipo', 'area:id,nombre,slug']);

        return response()->json([
            'mensaje' => 'Solicitud recibida y analizada.',
            'data' => [
                'id' => $solicitud->id,
                'area' => $solicitud->area?->nombre,
                'tipo_contacto' => $solicitud->tipo_contacto,
                'prioridad' => $solicitud->prioridad,
                'sentimiento' => $solicitud->sentimiento,
                'resumen' => $solicitud->resumen,
                'datos_extraidos' => $solicitud->datos_extraidos,
                'borrador_respuesta' => $solicitud->borrador_respuesta,
                'procesado_por' => $solicitud->procesado_por,
                'contacto' => $solicitud->contacto,
                'url' => route('solicitudes.show', $solicitud),
            ],
        ], 201);
    }

    /** Si DEMO_API_TOKEN está definido en .env, se exige el header X-Api-Token. */
    private function verificarToken(Request $request): void
    {
        $token = config('services.demo_api.token');

        if (filled($token) && ! hash_equals($token, (string) $request->header('X-Api-Token'))) {
            abort(401, 'Token inválido.');
        }
    }
}
