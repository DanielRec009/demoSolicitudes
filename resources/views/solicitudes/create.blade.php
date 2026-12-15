@extends('layouts.app')

@section('titulo', 'Nueva solicitud')

@section('contenido')
    <div class="mx-auto max-w-2xl">
        <div class="border-b border-neutral-200 pb-5">
            <h2 class="text-2xl font-semibold tracking-tight">Formulario de contacto</h2>
            <p class="mt-1 text-sm text-neutral-500">Así lo vería una persona en el sitio web de la organización. Al enviarlo, el sistema lo analiza y lo registra en el CRM.</p>
        </div>

        <form method="POST" action="{{ route('solicitudes.store') }}" class="card mt-6 space-y-5 p-6"
              onsubmit="const b=this.querySelector('[type=submit]'); b.disabled=true; b.innerText='{{ $motorIA === 'reglas' ? 'Procesando…' : 'Analizando con IA…' }}';">
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium">Nombre completo</span>
                    <input name="nombre" value="{{ old('nombre') }}" required class="input mt-1.5">
                    @error('nombre') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-medium">Correo electrónico</span>
                    <input type="email" name="email" value="{{ old('email') }}" required class="input mt-1.5">
                    @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium">Teléfono <span class="font-normal text-neutral-400">(opcional)</span></span>
                    <input name="telefono" value="{{ old('telefono') }}" class="input mt-1.5">
                </label>
                <label class="block">
                    <span class="text-sm font-medium">Asunto <span class="font-normal text-neutral-400">(opcional)</span></span>
                    <input name="asunto" value="{{ old('asunto') }}" class="input mt-1.5">
                </label>
            </div>

            <label class="block">
                <span class="text-sm font-medium">Mensaje</span>
                <textarea name="mensaje" rows="7" required placeholder="Escribe tu consulta…"
                          class="mt-1.5 w-full rounded-md border border-neutral-200 px-3 py-2 text-sm shadow-xs outline-none placeholder:text-neutral-400 focus:border-neutral-400 focus:ring-3 focus:ring-neutral-200">{{ old('mensaje') }}</textarea>
                @error('mensaje') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-5">
                <button type="button" class="btn-outline"
                        onclick="const f=this.form;
                                 f.nombre.value='Gabriela Menjívar';
                                 f.email.value='gaby.menjivar@example.com';
                                 f.asunto.value='';
                                 f.mensaje.value='Hola! Trabajo en una farmacia en San Miguel y el gerente quiere donar medicamentos que están por vencer en marzo, más o menos \$800 en producto. ¿Ustedes los reciben? Ah y yo personalmente quisiera ayudar como voluntaria en la próxima jornada médica si se hace en oriente. Pueden llamarme al 7788-1122, de preferencia en la tarde.';">
                    <i data-lucide="wand-sparkles" class="size-4"></i> Rellenar con ejemplo
                </button>
                <button type="submit" class="btn-primary">
                    <i data-lucide="send" class="size-4"></i> Enviar solicitud
                </button>
            </div>
        </form>
    </div>
@endsection
