@extends('layouts.app')

@section('titulo', 'Solicitud #'.$solicitud->id)

@section('contenido')
    @php
        $d = $solicitud->datos_extraidos ?? [];
        $extraidos = array_filter([
            ['phone', 'Teléfono', $d['telefono'] ?? null],
            ['building-2', 'Organización', $d['organizacion'] ?? null],
            ['circle-dollar-sign', 'Monto', $d['monto'] ?? null],
            ['calendar', 'Fecha / plazo', $d['fecha'] ?? null],
        ], fn ($x) => filled($x[2]));
    @endphp

    {{-- Encabezado --}}
    <nav class="flex items-center gap-1.5 text-sm text-neutral-500">
        <a href="{{ route('solicitudes.index') }}" class="hover:text-neutral-900">Bandeja</a>
        <i data-lucide="chevron-right" class="size-3.5"></i>
        <span class="text-neutral-900">Solicitud #{{ $solicitud->id }}</span>
    </nav>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4 border-b border-neutral-200 pb-5">
        <div class="flex items-center gap-4">
            <span class="grid size-12 place-items-center rounded-full border border-neutral-200 bg-neutral-50 text-sm font-semibold">{{ $solicitud->iniciales() }}</span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-semibold tracking-tight">{{ $solicitud->asunto ?: 'Solicitud de '.$solicitud->contacto->nombre }}</h2>
                    <span class="badge {{ $solicitud->colorEstado() }}">{{ $solicitud->etiquetaEstado() }}</span>
                    <span class="badge {{ $solicitud->colorPrioridad() }}">Prioridad {{ $solicitud->prioridad }}</span>
                </div>
                <p class="mt-1 text-sm text-neutral-500">
                    {{ $solicitud->contacto->nombre }} · {{ $solicitud->contacto->email }} · vía {{ $solicitud->canal }} · {{ $solicitud->created_at->format('d/m/Y H:i') }}
                </p>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            {{-- Mensaje original --}}
            <section class="card p-6">
                <p class="label flex items-center gap-1.5"><i data-lucide="mail" class="size-3.5"></i> Mensaje original</p>
                <p class="mt-3 text-[15px] leading-relaxed whitespace-pre-line text-neutral-700">{{ $solicitud->mensaje }}</p>
            </section>

            {{-- Análisis --}}
            <section class="relative overflow-hidden rounded-xl border border-neutral-200 bg-gradient-to-br from-white via-white to-indigo-50 p-6">
                <div class="pointer-events-none absolute -top-24 -right-20 size-80 rounded-full bg-[radial-gradient(circle,rgba(99,102,241,0.14),transparent_65%)]"></div>
                <div class="relative">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="flex items-center gap-2 font-semibold">
                            <span class="grid size-8 place-items-center rounded-md bg-gradient-to-br from-violet-500 to-indigo-600 text-white">
                                <i data-lucide="sparkles" class="size-4"></i>
                            </span>
                            Análisis automático
                        </h3>
                        <span class="badge rounded-full border-neutral-200 bg-white px-3 py-1 text-neutral-600 shadow-xs">
                            {{ $solicitud->procesado_por === 'ia' ? 'Hecho con IA' : 'Hecho con reglas (sin IA)' }}
                        </span>
                    </div>
                    <p class="mt-4 text-[15px] leading-relaxed text-neutral-800">{{ $solicitud->resumen }}</p>

                    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <div class="rounded-lg border border-neutral-200 bg-white/80 p-3">
                            <p class="label">Área asignada</p>
                            <p class="mt-1 flex items-center gap-2 font-medium">
                                @if ($solicitud->area)<span class="size-2 rounded-full bg-{{ $solicitud->area->color }}-500"></span>@endif
                                {{ $solicitud->area?->nombre ?? '—' }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-neutral-200 bg-white/80 p-3">
                            <p class="label">Tipo de contacto</p>
                            <p class="mt-1 font-medium">{{ ucfirst($solicitud->tipo_contacto) }}</p>
                        </div>
                        <div class="rounded-lg border border-neutral-200 bg-white/80 p-3">
                            <p class="label">Prioridad</p>
                            <p class="mt-1"><span class="badge {{ $solicitud->colorPrioridad() }}">{{ ucfirst($solicitud->prioridad) }}</span></p>
                        </div>
                        <div class="rounded-lg border border-neutral-200 bg-white/80 p-3">
                            <p class="label">Sentimiento</p>
                            <p class="mt-1 font-medium">{{ $solicitud->iconoSentimiento() }} {{ ucfirst($solicitud->sentimiento) }}</p>
                        </div>
                    </div>

                    @if ($extraidos || ! empty($d['otras_solicitudes']))
                        <div class="mt-4 rounded-lg border border-neutral-200 bg-white/80 p-4">
                            <p class="label">Datos detectados</p>
                            <ul class="mt-2 space-y-1.5 text-sm">
                                @foreach ($extraidos as [$icono, $k, $v])
                                    <li class="flex items-center gap-2">
                                        <i data-lucide="{{ $icono }}" class="size-4 text-neutral-400"></i>
                                        <span class="text-neutral-500">{{ $k }}:</span> {{ $v }}
                                    </li>
                                @endforeach
                                @foreach ($d['otras_solicitudes'] ?? [] as $otra)
                                    <li class="flex items-center gap-2">
                                        <i data-lucide="corner-down-right" class="size-4 text-neutral-400"></i>
                                        <span class="text-neutral-500">También pide:</span> {{ $otra }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Respuesta --}}
            <section class="card p-6">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-semibold">Borrador de respuesta</h3>
                    <span class="text-xs text-neutral-500">Para: {{ $solicitud->contacto->email }}</span>
                </div>
                <p class="mt-1 text-xs text-neutral-500">Generado automáticamente. Revísalo y edítalo antes de enviarlo: la decisión final es de una persona.</p>
                <form method="POST" action="{{ route('solicitudes.responder', $solicitud) }}" class="mt-4">
                    @csrf
                    <textarea name="borrador_respuesta" rows="10"
                              class="w-full rounded-lg border border-neutral-200 px-3 py-2.5 text-sm leading-relaxed shadow-xs outline-none focus:border-neutral-400 focus:ring-3 focus:ring-neutral-200">{{ old('borrador_respuesta', $solicitud->borrador_respuesta) }}</textarea>
                    <div class="mt-3 flex justify-end">
                        @if ($solicitud->estado === 'respondida')
                            <span class="flex items-center gap-1.5 text-sm text-emerald-700">
                                <i data-lucide="circle-check" class="size-4"></i> Respondida el {{ $solicitud->respondida_at?->format('d/m/Y H:i') }}
                            </span>
                        @else
                            <button class="btn-primary">
                                <i data-lucide="send" class="size-4"></i>
                                Enviar respuesta a {{ \Illuminate\Support\Str::of($solicitud->contacto->nombre)->explode(' ')->first() }}
                            </button>
                        @endif
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            {{-- Gestión --}}
            <section class="card p-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold"><i data-lucide="sliders-horizontal" class="size-4"></i> Gestión</h3>
                <p class="mt-1 text-xs text-neutral-500">Corrige lo que propuso el sistema si hace falta.</p>
                <form method="POST" action="{{ route('solicitudes.update', $solicitud) }}" class="mt-4 space-y-3">
                    @csrf @method('PUT')
                    <input type="hidden" name="borrador_respuesta" value="{{ $solicitud->borrador_respuesta }}">
                    <label class="block">
                        <span class="label">Área</span>
                        <select name="area_id" class="input mt-1">
                            @foreach ($areas as $a)
                                <option value="{{ $a->id }}" @selected($a->id == $solicitud->area_id)>{{ $a->nombre }} — {{ $a->responsable }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="label">Prioridad</span>
                        <select name="prioridad" class="input mt-1">
                            @foreach (\App\Models\Solicitud::PRIORIDADES as $p)
                                <option value="{{ $p }}" @selected($p === $solicitud->prioridad)>{{ ucfirst($p) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="label">Estado</span>
                        <select name="estado" class="input mt-1">
                            @foreach (['nueva' => 'Nueva', 'en_proceso' => 'En proceso', 'respondida' => 'Respondida'] as $v => $t)
                                <option value="{{ $v }}" @selected($v === $solicitud->estado)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn-primary w-full">Guardar cambios</button>
                </form>
            </section>

            {{-- Ficha del contacto --}}
            <section class="card p-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold"><i data-lucide="contact-round" class="size-4"></i> Ficha del contacto</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach ([
                        ['user', 'Nombre', $solicitud->contacto->nombre],
                        ['mail', 'Correo', $solicitud->contacto->email],
                        ['phone', 'Teléfono', $solicitud->contacto->telefono],
                        ['building-2', 'Organización', $solicitud->contacto->organizacion],
                        ['tag', 'Tipo', ucfirst($solicitud->contacto->tipo)],
                    ] as [$icono, $k, $v])
                        <div class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-md border border-neutral-200 bg-neutral-50">
                                <i data-lucide="{{ $icono }}" class="size-4 text-neutral-500"></i>
                            </span>
                            <div class="min-w-0">
                                <dt class="label">{{ $k }}</dt>
                                <dd class="truncate">{{ $v ?: '—' }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                <p class="label mt-6">Historial</p>
                @forelse ($historial as $h)
                    <a href="{{ route('solicitudes.show', $h) }}" class="mt-2 block rounded-lg border border-neutral-200 p-3 text-xs transition hover:bg-neutral-50">
                        <span class="text-neutral-400">{{ $h->created_at->format('d/m/Y') }} · {{ $h->area?->nombre }}</span>
                        <span class="mt-1 block text-neutral-700">{{ \Illuminate\Support\Str::limit($h->resumen, 90) }}</span>
                    </a>
                @empty
                    <p class="mt-2 text-xs text-neutral-400">Primera solicitud de este contacto.</p>
                @endforelse
            </section>
        </aside>
    </div>
@endsection
