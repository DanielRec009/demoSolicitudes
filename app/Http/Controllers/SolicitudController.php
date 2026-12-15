<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Solicitud;
use App\Services\ProcesadorSolicitudes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SolicitudController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->only(['area', 'prioridad', 'estado', 'q']);

        $solicitudes = Solicitud::with(['contacto', 'area'])
            ->when($filtros['area'] ?? null, fn ($q, $v) => $q->whereHas('area', fn ($a) => $a->where('slug', $v)))
            ->when($filtros['prioridad'] ?? null, fn ($q, $v) => $q->where('prioridad', $v))
            ->when($filtros['estado'] ?? null, fn ($q, $v) => $q->where('estado', $v))
            ->when($filtros['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('mensaje', 'like', "%{$v}%")
                ->orWhere('resumen', 'like', "%{$v}%")
                ->orWhereHas('contacto', fn ($c) => $c->where('nombre', 'like', "%{$v}%"))))
            ->orderByRaw("CASE estado WHEN 'nueva' THEN 0 WHEN 'en_proceso' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE prioridad WHEN 'alta' THEN 0 WHEN 'media' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $total = Solicitud::count();

        $stats = [
            'total' => $total,
            'nuevas' => Solicitud::where('estado', 'nueva')->count(),
            'urgentes' => Solicitud::where('prioridad', 'alta')->where('estado', '!=', 'respondida')->count(),
            'respondidas' => Solicitud::where('estado', 'respondida')->count(),
            'tiempo_ahorrado' => $this->formatoTiempo($total * Solicitud::MINUTOS_MANUALES),
        ];

        $stats['tasa_respuesta'] = $total ? round($stats['respondidas'] / $total * 100) : 0;
        $stats['con_ia'] = Solicitud::where('procesado_por', 'ia')->count();

        $areas = Area::withCount([
            'solicitudes',
            'solicitudes as pendientes_count' => fn ($q) => $q->where('estado', '!=', 'respondida'),
        ])
            ->orderByDesc('solicitudes_count')
            ->get();

        return view('solicitudes.index', compact('solicitudes', 'stats', 'areas', 'filtros'));
    }

    public function create(): View
    {
        return view('solicitudes.create');
    }

    public function store(Request $request, ProcesadorSolicitudes $procesador): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'asunto' => ['nullable', 'string', 'max:160'],
            'mensaje' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $solicitud = $procesador->procesar($datos + ['canal' => 'formulario']);

        return redirect()
            ->route('solicitudes.show', $solicitud)
            ->with('ok', 'Solicitud recibida y analizada.');
    }

    public function show(Solicitud $solicitud): View
    {
        $solicitud->load(['area', 'contacto.solicitudes.area']);

        return view('solicitudes.show', [
            'solicitud' => $solicitud,
            'areas' => Area::orderBy('nombre')->get(),
            'historial' => $solicitud->contacto->solicitudes->where('id', '!=', $solicitud->id),
        ]);
    }

    /** Permite que una persona corrija lo que hizo la IA. */
    public function update(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $datos = $request->validate([
            'area_id' => ['nullable', 'exists:areas,id'],
            'prioridad' => ['required', Rule::in(Solicitud::PRIORIDADES)],
            'estado' => ['required', Rule::in(Solicitud::ESTADOS)],
            'borrador_respuesta' => ['nullable', 'string', 'max:5000'],
        ]);

        $solicitud->update($datos);

        return back()->with('ok', 'Cambios guardados.');
    }

    /** Simula el envío de la respuesta (en producción enviaría un correo). */
    public function responder(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $datos = $request->validate([
            'borrador_respuesta' => ['required', 'string', 'max:5000'],
        ]);

        $solicitud->update($datos + [
            'estado' => 'respondida',
            'respondida_at' => now(),
        ]);

        return redirect()
            ->route('solicitudes.index')
            ->with('ok', "Respuesta enviada a {$solicitud->contacto->nombre}.");
    }

    private function formatoTiempo(int $minutos): string
    {
        return $minutos < 60 ? "{$minutos} min" : round($minutos / 60, 1).' h';
    }
}
