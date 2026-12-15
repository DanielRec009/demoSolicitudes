@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    @php
        $hayFiltros = collect($filtros)->filter()->isNotEmpty();
        $totalAreas = max($areas->sum('solicitudes_count'), 1);
    @endphp

    {{-- Encabezado de la página --}}
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-neutral-200 pb-5">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-2xl font-semibold tracking-tight">Bandeja de solicitudes</h2>
                <span class="badge border-neutral-200 bg-white text-neutral-700">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span> En vivo
                </span>
            </div>
            <p class="mt-1 text-sm text-neutral-500">Cada mensaje llega clasificado, asignado a su área y con un borrador de respuesta listo para revisar.</p>
            <p class="mt-2 flex items-center gap-1.5 text-xs text-neutral-500">
                <i data-lucide="refresh-cw" class="size-3.5"></i>
                Actualizado {{ now()->format('d/m/Y H:i') }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ url('/api/solicitudes') }}" target="_blank" class="btn-outline">
                <i data-lucide="download" class="size-4"></i> Exportar JSON
            </a>
        </div>
    </div>

    @unless ($hayFiltros)
        {{-- Bienvenida --}}
        <section class="relative mt-6 overflow-hidden rounded-xl border border-neutral-200 bg-gradient-to-r from-white via-white to-emerald-50 p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-[radial-gradient(circle,rgba(16,185,129,0.15),transparent_65%)]"></div>
            <div class="pointer-events-none absolute -bottom-32 left-1/3 size-96 rounded-full bg-[radial-gradient(circle,rgba(14,165,233,0.12),transparent_65%)]"></div>

            <div class="relative">
                <div class="flex flex-wrap gap-2">
                    <span class="badge rounded-full border-neutral-200 bg-white px-3 py-1 text-neutral-700 shadow-xs">
                        <i data-lucide="sparkles" class="size-3.5"></i>
                        {{ $motorIA === 'reglas' ? 'Clasificación automática por reglas' : 'Análisis con IA · '.$motorIA }}
                    </span>
                    <span class="badge rounded-full border-neutral-200 bg-white px-3 py-1 text-neutral-700 shadow-xs">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span> En vivo
                    </span>
                </div>

                <h3 class="mt-5 text-3xl font-semibold tracking-tight sm:text-4xl">Hola, Equipo de Atención</h3>
                <p class="mt-3 max-w-2xl text-base leading-relaxed text-neutral-600">
                    Hoy tienen <strong class="text-neutral-900">{{ $stats['nuevas'] }} {{ $stats['nuevas'] === 1 ? 'solicitud nueva' : 'solicitudes nuevas' }}</strong>
                    y <strong class="text-neutral-900">{{ $stats['urgentes'] }} {{ $stats['urgentes'] === 1 ? 'urgente' : 'urgentes' }}</strong> esperando respuesta.
                    Todas ya están clasificadas y con un borrador listo.
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-x-8 gap-y-4">
                    <div>
                        <p class="text-xs font-medium tracking-wide text-neutral-500 uppercase">Recibidas</p>
                        <p class="mt-1 text-2xl font-semibold">{{ $stats['total'] }}</p>
                    </div>
                    <div class="h-10 w-px bg-neutral-200"></div>
                    <div>
                        <p class="text-xs font-medium tracking-wide text-neutral-500 uppercase">Tasa de respuesta</p>
                        <p class="mt-1 text-2xl font-semibold">{{ $stats['tasa_respuesta'] }}%</p>
                    </div>
                    <div class="h-10 w-px bg-neutral-200"></div>
                    <div>
                        <p class="text-xs font-medium tracking-wide text-neutral-500 uppercase">Tiempo ahorrado</p>
                        <p class="mt-1 flex items-center gap-2 text-2xl font-semibold">
                            <span class="size-2 rounded-full bg-emerald-500"></span>{{ $stats['tiempo_ahorrado'] }}
                        </p>
                    </div>
                    <div class="hidden h-10 w-px bg-neutral-200 md:block"></div>
                    <div class="flex items-center gap-3">
                        <div class="flex -space-x-2">
                            @foreach ($areas->take(4) as $a)
                                <span title="{{ $a->responsable }} · {{ $a->nombre }}"
                                      class="grid size-9 place-items-center rounded-full border-2 border-white bg-{{ $a->color }}-100 text-xs font-semibold text-{{ $a->color }}-700">
                                    {{ collect(explode(' ', $a->responsable))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}
                                </span>
                            @endforeach
                        </div>
                        <span class="text-sm text-neutral-500">responsables de área</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Indicadores --}}
        @php
            $kpis = [
                ['Nuevas', $stats['nuevas'], 'inbox', 'from-violet-500 to-purple-600', 'Por revisar', 'border-violet-200 bg-violet-50 text-violet-700'],
                ['Urgentes pendientes', $stats['urgentes'], 'triangle-alert', 'from-orange-500 to-red-600', 'Prioridad alta', 'border-red-200 bg-red-50 text-red-700'],
                ['Respondidas', $stats['respondidas'], 'circle-check-big', 'from-emerald-500 to-teal-600', $stats['tasa_respuesta'].'%', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
                ['Analizadas con IA', $stats['con_ia'], 'sparkles', 'from-cyan-500 to-blue-600', 'de '.$stats['total'], 'border-sky-200 bg-sky-50 text-sky-700'],
            ];
        @endphp
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kpis as [$titulo, $valor, $icono, $degradado, $etiqueta, $colorEtiqueta])
                <div class="card dot-grid p-5">
                    <div class="flex items-start justify-between">
                        <div class="grid size-11 place-items-center rounded-lg border border-neutral-200 bg-white p-0.5 shadow-sm">
                            <span class="grid size-full place-items-center rounded-md bg-gradient-to-br {{ $degradado }} text-white">
                                <i data-lucide="{{ $icono }}" class="size-5"></i>
                            </span>
                        </div>
                        <span class="badge {{ $colorEtiqueta }}">{{ $etiqueta }}</span>
                    </div>
                    <p class="mt-5 text-sm text-neutral-500">{{ $titulo }}</p>
                    <p class="mt-1 text-3xl font-semibold tracking-tight">{{ $valor }}</p>
                </div>
            @endforeach
        </div>

        {{-- Distribución por área --}}
        <section class="card mt-4 p-5">
            <div class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-lg border border-neutral-200 bg-neutral-900 text-white shadow-sm">
                    <i data-lucide="activity" class="size-5"></i>
                </span>
                <h3 class="font-semibold">Distribución por área</h3>
                <span class="ml-auto text-sm text-neutral-500">{{ $stats['total'] }} solicitudes</span>
            </div>
            <div class="mt-5 flex h-2 gap-1">
                @foreach ($areas->where('solicitudes_count', '>', 0) as $a)
                    <span class="rounded-full bg-{{ $a->color }}-500" style="width: {{ $a->solicitudes_count / $totalAreas * 100 }}%"></span>
                @endforeach
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($areas as $a)
                    <a href="{{ route('solicitudes.index', ['area' => $a->slug]) }}" class="rounded-lg border border-neutral-200 p-3 transition hover:bg-neutral-50">
                        <p class="flex items-center gap-2 text-xs font-medium text-neutral-500">
                            <span class="size-2 rounded-full bg-{{ $a->color }}-500"></span>{{ $a->nombre }}
                        </p>
                        <p class="mt-1.5 text-xl font-semibold">{{ round($a->solicitudes_count / $totalAreas * 100) }}%</p>
                        <p class="text-xs text-neutral-500">{{ $a->pendientes_count }} {{ $a->pendientes_count === 1 ? 'pendiente' : 'pendientes' }} · {{ $a->responsable }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endunless

    {{-- Tabla de solicitudes --}}
    <section class="mt-6">
        <form method="GET" class="mb-3 flex flex-wrap items-center gap-2">
            @if (! empty($filtros['area']))
                <input type="hidden" name="area" value="{{ $filtros['area'] }}">
            @endif
            <div class="relative min-w-60 flex-1 sm:max-w-xs">
                <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-neutral-400"></i>
                <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Buscar por nombre o contenido…" class="input pl-9">
            </div>
            <select name="prioridad" class="input w-auto" onchange="this.form.submit()">
                <option value="">Toda prioridad</option>
                @foreach (['alta', 'media', 'baja'] as $p)
                    <option value="{{ $p }}" @selected(($filtros['prioridad'] ?? '') === $p)>Prioridad {{ $p }}</option>
                @endforeach
            </select>
            <select name="estado" class="input w-auto" onchange="this.form.submit()">
                <option value="">Todo estado</option>
                @foreach (['nueva' => 'Nueva', 'en_proceso' => 'En proceso', 'respondida' => 'Respondida'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected(($filtros['estado'] ?? '') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
            @if ($hayFiltros)
                <a href="{{ route('solicitudes.index') }}" class="inline-flex h-9 items-center gap-2 rounded-md px-3 text-sm font-medium text-neutral-500 hover:text-neutral-900">
                    <i data-lucide="x" class="size-4"></i> Limpiar filtros
                </a>
            @endif
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-neutral-200 text-left">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium [&>th]:whitespace-nowrap">
                            <th>Contacto</th>
                            <th>Resumen</th>
                            <th>Área</th>
                            <th>Prioridad</th>
                            <th>Estado</th>
                            <th>Recibida</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($solicitudes as $s)
                            <tr class="cursor-pointer transition hover:bg-neutral-50 [&>td]:px-4 [&>td]:py-3"
                                onclick="location.href='{{ route('solicitudes.show', $s) }}'">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full border border-neutral-200 bg-neutral-50 text-xs font-semibold text-neutral-700">
                                            {{ $s->iniciales() }}
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('solicitudes.show', $s) }}" class="block truncate font-medium">{{ $s->contacto->nombre }}</a>
                                            <span class="block truncate text-xs text-neutral-500">{{ ucfirst($s->tipo_contacto) }} · vía {{ $s->canal }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="max-w-md">
                                    <p class="line-clamp-2 text-neutral-600">{{ $s->resumen }}</p>
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($s->area)
                                        <span class="flex items-center gap-2 text-neutral-700">
                                            <span class="size-2 rounded-full bg-{{ $s->area->color }}-500"></span>{{ $s->area->nombre }}
                                        </span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $s->colorPrioridad() }}">{{ ucfirst($s->prioridad) }}</span></td>
                                <td>
                                    <div class="flex items-center gap-1.5">
                                        <span class="badge {{ $s->colorEstado() }}">{{ $s->etiquetaEstado() }}</span>
                                        <span title="Sentimiento: {{ $s->sentimiento }}">{{ $s->iconoSentimiento() }}</span>
                                        @if ($s->procesado_por === 'ia')
                                            <i data-lucide="sparkles" class="size-3.5 text-indigo-500" title="Analizado con IA"></i>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-neutral-500">{{ $s->created_at->diffForHumans() }}</td>
                                <td><i data-lucide="chevron-right" class="size-4 text-neutral-400"></i></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-16 text-center">
                                    <p class="text-sm text-neutral-500">No hay solicitudes con estos filtros.</p>
                                    <a href="{{ route('solicitudes.create') }}" class="mt-3 inline-block text-sm font-medium underline underline-offset-4">Enviar una solicitud de prueba</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 px-4 py-3 text-sm text-neutral-500">
                <span>Página {{ $solicitudes->currentPage() }} de {{ max($solicitudes->lastPage(), 1) }} · {{ $solicitudes->total() }} solicitudes</span>
                <div class="flex items-center gap-2">
                    <a href="{{ $solicitudes->previousPageUrl() ?? '#' }}" class="btn-outline h-8 px-3 {{ $solicitudes->onFirstPage() ? 'pointer-events-none opacity-50' : '' }}">Anterior</a>
                    @for ($p = 1; $p <= $solicitudes->lastPage(); $p++)
                        <a href="{{ $solicitudes->url($p) }}" class="{{ $p === $solicitudes->currentPage() ? 'btn-primary' : 'btn-outline' }} h-8 w-8 px-0">{{ $p }}</a>
                    @endfor
                    <a href="{{ $solicitudes->nextPageUrl() ?? '#' }}" class="btn-outline h-8 px-3 {{ $solicitudes->hasMorePages() ? '' : 'pointer-events-none opacity-50' }}">Siguiente</a>
                </div>
            </div>
        </div>
    </section>
@endsection
