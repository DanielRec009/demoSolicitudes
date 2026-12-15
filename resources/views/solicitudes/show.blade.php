@extends('layouts.app')

@section('titulo', 'Solicitud #'.$solicitud->id)

@section('contenido')
    @php $d = $solicitud->datos_extraidos ?? []; @endphp

    <a href="{{ route('solicitudes.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← Volver al panel</a>

    <div class="mt-4 grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            {{-- Mensaje original --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold">{{ $solicitud->asunto ?: 'Solicitud #'.$solicitud->id }}</h1>
                    <span class="rounded-full px-2.5 py-1 text-xs ring-1 {{ $solicitud->colorEstado() }}">{{ $solicitud->etiquetaEstado() }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $solicitud->contacto->nombre }} · {{ $solicitud->contacto->email }} · vía {{ $solicitud->canal }} · {{ $solicitud->created_at->format('d/m/Y H:i') }}
                </p>
                <p class="mt-5 whitespace-pre-line text-[15px] leading-relaxed text-slate-700">{{ $solicitud->mensaje }}</p>
            </section>

            {{-- Análisis --}}
            <section class="rounded-2xl border border-indigo-200 bg-indigo-50/60 p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-indigo-900">✦ Análisis automático</h2>
                    <span class="text-xs text-indigo-700">{{ $solicitud->procesado_por === 'ia' ? 'Hecho con IA' : 'Hecho con reglas (modo sin IA)' }}</span>
                </div>
                <p class="mt-3 text-sm text-indigo-950">{{ $solicitud->resumen }}</p>

                <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-indigo-700">Área asignada</dt><dd class="font-medium">{{ $solicitud->area?->nombre ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-indigo-700">Tipo de contacto</dt><dd class="font-medium">{{ ucfirst($solicitud->tipo_contacto) }}</dd></div>
                    <div><dt class="text-xs text-indigo-700">Prioridad</dt><dd><span class="rounded-full px-2 py-0.5 text-xs ring-1 {{ $solicitud->colorPrioridad() }}">{{ ucfirst($solicitud->prioridad) }}</span></dd></div>
                    <div><dt class="text-xs text-indigo-700">Sentimiento</dt><dd class="font-medium">{{ $solicitud->iconoSentimiento() }} {{ ucfirst($solicitud->sentimiento) }}</dd></div>
                </dl>

                @php
                    $extraidos = array_filter([
                        'Teléfono' => $d['telefono'] ?? null,
                        'Organización' => $d['organizacion'] ?? null,
                        'Monto' => $d['monto'] ?? null,
                        'Fecha / plazo' => $d['fecha'] ?? null,
                    ]);
                @endphp
                @if ($extraidos || ! empty($d['otras_solicitudes']))
                    <div class="mt-5 rounded-xl bg-white/70 p-4 text-sm">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-indigo-700">Datos detectados</p>
                        <ul class="space-y-1">
                            @foreach ($extraidos as $k => $v)
                                <li><span class="text-slate-500">{{ $k }}:</span> {{ $v }}</li>
                            @endforeach
                            @foreach ($d['otras_solicitudes'] ?? [] as $otra)
                                <li><span class="text-slate-500">También pide:</span> {{ $otra }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            {{-- Respuesta --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold">Borrador de respuesta</h2>
                <p class="mt-1 text-xs text-slate-500">Generado automáticamente. Revísalo y edítalo antes de enviarlo: la decisión final es de una persona.</p>
                <form method="POST" action="{{ route('solicitudes.responder', $solicitud) }}" class="mt-4">
                    @csrf
                    <textarea name="borrador_respuesta" rows="10"
                              class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm leading-relaxed focus:border-indigo-400 focus:outline-none">{{ old('borrador_respuesta', $solicitud->borrador_respuesta) }}</textarea>
                    <div class="mt-3 flex justify-end">
                        @if ($solicitud->estado === 'respondida')
                            <span class="text-sm text-emerald-700">✓ Respondida el {{ $solicitud->respondida_at?->format('d/m/Y H:i') }}</span>
                        @else
                            <button class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                Enviar respuesta a {{ \Illuminate\Support\Str::of($solicitud->contacto->nombre)->explode(' ')->first() }}
                            </button>
                        @endif
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            {{-- Corrección manual --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold">Gestión</h2>
                <form method="POST" action="{{ route('solicitudes.update', $solicitud) }}" class="mt-4 space-y-3 text-sm">
                    @csrf @method('PUT')
                    <input type="hidden" name="borrador_respuesta" value="{{ $solicitud->borrador_respuesta }}">
                    <label class="block">
                        <span class="text-xs text-slate-500">Área</span>
                        <select name="area_id" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-1.5">
                            @foreach ($areas as $a)
                                <option value="{{ $a->id }}" @selected($a->id == $solicitud->area_id)>{{ $a->nombre }} — {{ $a->responsable }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-xs text-slate-500">Prioridad</span>
                        <select name="prioridad" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-1.5">
                            @foreach (\App\Models\Solicitud::PRIORIDADES as $p)
                                <option value="{{ $p }}" @selected($p === $solicitud->prioridad)>{{ ucfirst($p) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-xs text-slate-500">Estado</span>
                        <select name="estado" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-1.5">
                            @foreach (['nueva' => 'Nueva', 'en_proceso' => 'En proceso', 'respondida' => 'Respondida'] as $v => $t)
                                <option value="{{ $v }}" @selected($v === $solicitud->estado)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="w-full rounded-lg bg-slate-900 py-2 font-medium text-white hover:bg-slate-700">Guardar cambios</button>
                </form>
            </section>

            {{-- Ficha del contacto (CRM) --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold">Ficha del contacto</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-xs text-slate-500">Nombre</dt><dd>{{ $solicitud->contacto->nombre }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Correo</dt><dd>{{ $solicitud->contacto->email }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Teléfono</dt><dd>{{ $solicitud->contacto->telefono ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Organización</dt><dd>{{ $solicitud->contacto->organizacion ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Tipo</dt><dd>{{ ucfirst($solicitud->contacto->tipo) }}</dd></div>
                </dl>

                <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-slate-500">Historial</p>
                @forelse ($historial as $h)
                    <a href="{{ route('solicitudes.show', $h) }}" class="mt-2 block rounded-lg bg-slate-50 p-3 text-xs hover:bg-slate-100">
                        <span class="text-slate-400">{{ $h->created_at->format('d/m/Y') }} · {{ $h->area?->nombre }}</span>
                        <span class="mt-1 block text-slate-700">{{ \Illuminate\Support\Str::limit($h->resumen, 90) }}</span>
                    </a>
                @empty
                    <p class="mt-2 text-xs text-slate-400">Primera solicitud de este contacto.</p>
                @endforelse
            </section>
        </aside>
    </div>
@endsection
