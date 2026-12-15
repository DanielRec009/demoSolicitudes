@extends('layouts.app')

@section('titulo', 'Nueva solicitud')

@section('contenido')
    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold tracking-tight">Formulario de contacto</h1>
        <p class="mt-1 text-sm text-slate-500">Así lo vería una persona en el sitio web de la organización. Al enviarlo, la IA lo analiza y lo registra en el CRM.</p>

        <form method="POST" action="{{ route('solicitudes.store') }}" class="mt-8 space-y-5 rounded-2xl border border-slate-200 bg-white p-6"
              onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').innerText='Analizando con IA…';">
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium">Nombre completo</span>
                    <input name="nombre" value="{{ old('nombre') }}" required
                           class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none">
                    @error('nombre') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-medium">Correo electrónico</span>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none">
                    @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium">Teléfono <span class="text-slate-400">(opcional)</span></span>
                    <input name="telefono" value="{{ old('telefono') }}"
                           class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none">
                </label>
                <label class="block">
                    <span class="text-sm font-medium">Asunto <span class="text-slate-400">(opcional)</span></span>
                    <input name="asunto" value="{{ old('asunto') }}"
                           class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none">
                </label>
            </div>

            <label class="block">
                <span class="text-sm font-medium">Mensaje</span>
                <textarea name="mensaje" rows="7" required
                          class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none"
                          placeholder="Escribe tu consulta…">{{ old('mensaje') }}</textarea>
                @error('mensaje') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <div class="flex items-center justify-between gap-4">
                <button type="button" class="text-sm text-slate-500 hover:text-slate-800"
                        onclick="const f=this.form;
                                 f.nombre.value='Gabriela Menjívar';
                                 f.email.value='gaby.menjivar@example.com';
                                 f.asunto.value='';
                                 f.mensaje.value='Hola! Trabajo en una farmacia en San Miguel y el gerente quiere donar medicamentos que están por vencer en marzo, más o menos \$800 en producto. ¿Ustedes los reciben? Ah y yo personalmente quisiera ayudar como voluntaria en la próxima jornada médica si se hace en oriente. Pueden llamarme al 7788-1122, de preferencia en la tarde.';">
                    Rellenar con ejemplo
                </button>
                <button class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                    Enviar solicitud
                </button>
            </div>
        </form>
    </div>
@endsection
