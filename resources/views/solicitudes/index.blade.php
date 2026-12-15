@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Bandeja de solicitudes</h1>
            <p class="mt-1 text-sm text-slate-500">Cada mensaje llega clasificado, asignado a su área y con un borrador de respuesta listo para revisar.</p>
        </div>
    </div>

    {{-- Indicadores --}}
    <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-5">
        @php
            $tarjetas = [
                ['Total recibidas', $stats['total'], 'text-slate-900'],
                ['Nuevas', $stats['nuevas'], 'text-violet-700'],
                ['Urgentes pendientes', $stats['urgentes'], 'text-red-600'],
                ['Respondidas', $stats['respondidas'], 'text-emerald-700'],
                ['Tiempo ahorrado (est.)', $stats['tiempo_ahorrado'], 'text-indigo-700'],
            ];
        @endphp
        @foreach ($tarjetas as [$etiqueta, $valor, $color])
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $etiqueta }}</p>
                <p class="mt-2 text-3xl font-bold {{ $color }}">{{ $valor }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-[240px_1fr]">
        {{-- Áreas --}}
        <aside class="space-y-2">
            <p class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Áreas</p>
            <a href="{{ route('solicitudes.index', array_diff_key($filtros, ['area' => 1])) }}"
               class="flex items-center justify-between rounded-xl px-3 py-2 text-sm {{ empty($filtros['area']) ? 'bg-white font-semibold shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:bg-white' }}">
                Todas
            </a>
            @foreach ($areas as $area)
                <a href="{{ route('solicitudes.index', array_merge($filtros, ['area' => $area->slug])) }}"
                   class="flex items-center justify-between rounded-xl px-3 py-2 text-sm {{ ($filtros['area'] ?? null) === $area->slug ? 'bg-white font-semibold shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:bg-white' }}">
                    <span class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-{{ $area->color }}-500"></span>
                        {{ $area->nombre }}
                    </span>
                    @if ($area->pendientes_count)
                        <span class="rounded-full bg-slate-100 px-2 text-xs text-slate-600">{{ $area->pendientes_count }}</span>
                    @endif
                </a>
            @endforeach
        </aside>

        <section>
            {{-- Filtros --}}
            <form method="GET" class="mb-4 flex flex-wrap gap-2">
                @if (! empty($filtros['area']))
                    <input type="hidden" name="area" value="{{ $filtros['area'] }}">
                @endif
                <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Buscar por nombre o contenido…"
                       class="min-w-56 flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none">
                <select name="prioridad" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Prioridad</option>
                    @foreach (['alta', 'media', 'baja'] as $p)
                        <option value="{{ $p }}" @selected(($filtros['prioridad'] ?? '') === $p)>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
                <select name="estado" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Estado</option>
                    @foreach (['nueva' => 'Nueva', 'en_proceso' => 'En proceso', 'respondida' => 'Respondida'] as $valor => $texto)
                        <option value="{{ $valor }}" @selected(($filtros['estado'] ?? '') === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filtrar</button>
            </form>

            {{-- Lista --}}
            <div class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                @forelse ($solicitudes as $s)
                    <a href="{{ route('solicitudes.show', $s) }}" class="block px-5 py-4 transition hover:bg-slate-50">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $s->contacto->nombre }}</span>
                            <span class="text-xs text-slate-400">· {{ ucfirst($s->tipo_contacto) }} · vía {{ $s->canal }}</span>
                            <span class="ml-auto text-xs text-slate-400">{{ $s->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $s->resumen }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            @if ($s->area)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-slate-700">
                                    <span class="h-2 w-2 rounded-full bg-{{ $s->area->color }}-500"></span>{{ $s->area->nombre }}
                                </span>
                            @endif
                            <span class="rounded-full px-2.5 py-1 ring-1 {{ $s->colorPrioridad() }}">Prioridad {{ $s->prioridad }}</span>
                            <span class="rounded-full px-2.5 py-1 ring-1 {{ $s->colorEstado() }}">{{ $s->etiquetaEstado() }}</span>
                            <span title="Sentimiento: {{ $s->sentimiento }}">{{ $s->iconoSentimiento() }}</span>
                            @if ($s->procesado_por === 'ia')
                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-indigo-700 ring-1 ring-indigo-200">✦ Analizado con IA</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="px-5 py-16 text-center">
                        <p class="text-sm text-slate-500">No hay solicitudes con estos filtros.</p>
                        <a href="{{ route('solicitudes.create') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">Enviar una solicitud de prueba</a>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">{{ $solicitudes->links() }}</div>
        </section>
    </div>
@endsection
