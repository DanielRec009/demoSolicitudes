<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Panel') · Asistente de Solicitudes</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <style>body{font-family:Inter,ui-sans-serif,system-ui,sans-serif}</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
            <a href="{{ route('solicitudes.index') }}" class="flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-lg text-white">✦</span>
                <span>
                    <span class="block text-sm font-semibold leading-tight">Asistente de Solicitudes</span>
                    <span class="block text-xs text-slate-500">CRM + automatización con IA</span>
                </span>
            </a>
            <nav class="flex items-center gap-2 text-sm">
                @php $motor = app(\App\Services\ClasificadorIA::class)->nombreProveedor(); @endphp
                <span class="mr-2 hidden rounded-full px-3 py-1 text-xs sm:inline {{ $motor === 'reglas' ? 'bg-slate-100 text-slate-600' : 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200' }}">
                    {{ $motor === 'reglas' ? 'Motor: reglas (sin IA)' : '✦ Motor IA: '.$motor }}
                </span>
                <a href="{{ route('solicitudes.index') }}"
                   class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('solicitudes.index') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:text-slate-900' }}">Panel</a>
                <a href="{{ route('solicitudes.create') }}"
                   class="rounded-lg bg-indigo-600 px-3 py-2 font-medium text-white hover:bg-indigo-700">+ Nueva solicitud</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-8">
        @if (session('ok'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('ok') }}
            </div>
        @endif

        @yield('contenido')
    </main>
</body>
</html>
