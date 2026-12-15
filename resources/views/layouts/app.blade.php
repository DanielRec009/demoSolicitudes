<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Panel') · Asistente de Solicitudes</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/geist@5/index.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Geist Variable', ui-sans-serif, system-ui, sans-serif;
        }
        @layer components {
            .card { @apply rounded-xl border border-neutral-200 bg-white shadow-xs; }
            .btn { @apply inline-flex h-9 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium transition disabled:opacity-60; }
            .btn-primary { @apply inline-flex h-9 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium transition disabled:opacity-60 bg-neutral-900 text-white hover:bg-neutral-800; }
            .btn-outline { @apply inline-flex h-9 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium transition disabled:opacity-60 border border-neutral-200 bg-white text-neutral-900 shadow-xs hover:bg-neutral-50; }
            .input { @apply h-9 w-full rounded-md border border-neutral-200 bg-white px-3 text-sm shadow-xs outline-none placeholder:text-neutral-400 focus:border-neutral-400 focus:ring-3 focus:ring-neutral-200; }
            .badge { @apply inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap; }
            .label { @apply text-xs font-medium text-neutral-500; }
            .nav-link { @apply flex h-9 items-center gap-2.5 rounded-lg px-3 text-sm text-neutral-600 transition hover:bg-white hover:text-neutral-900; }
            .nav-link-activo { @apply bg-white font-medium text-neutral-900 shadow-xs ring-1 ring-neutral-200; }
            .dot-grid { background-image: radial-gradient(#e5e7eb 1px, transparent 1px); background-size: 16px 16px; }
        }
    </style>
</head>
<body class="h-svh overflow-hidden bg-neutral-50 font-sans text-neutral-900 antialiased">
<div class="flex h-full">

    {{-- Fondo oscuro del menú en móvil --}}
    <div id="velo" class="fixed inset-0 z-30 hidden bg-black/30 lg:hidden" onclick="alternarMenu()"></div>

    {{-- ============ MENÚ LATERAL ============ --}}
    <aside id="menu" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-neutral-50 p-3 transition-transform lg:static lg:translate-x-0">
        <a href="{{ route('solicitudes.index') }}" class="flex items-center gap-3 rounded-lg p-2 hover:bg-white">
            <span class="grid size-9 place-items-center rounded-lg bg-neutral-900 text-white">
                <i data-lucide="sparkles" class="size-4"></i>
            </span>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate text-sm font-semibold">Asistente</span>
                <span class="block text-xs text-neutral-500">Solicitudes IA</span>
            </span>
            <i data-lucide="chevrons-up-down" class="size-4 text-neutral-400"></i>
        </a>

        <nav class="mt-4 flex-1 space-y-5 overflow-y-auto text-sm">
            <div>
                <p class="px-3 pb-1.5 text-xs font-medium text-neutral-500">General</p>
                <a href="{{ route('solicitudes.index') }}"
                   class="nav-link {{ request()->routeIs('solicitudes.index') && ! request('area') ? 'nav-link-activo' : '' }}">
                    <i data-lucide="layout-dashboard" class="size-4"></i> Panel
                </a>
            </div>

            <div>
                <p class="px-3 pb-1.5 text-xs font-medium text-neutral-500">Solicitudes</p>
                <a href="{{ route('solicitudes.index', ['estado' => 'nueva']) }}"
                   class="nav-link {{ request('estado') === 'nueva' ? 'nav-link-activo' : '' }}">
                    <i data-lucide="inbox" class="size-4"></i> Bandeja
                    @if ($menuNuevas)
                        <span class="ml-auto rounded-md bg-violet-100 px-1.5 text-xs font-medium text-violet-700">{{ $menuNuevas }}</span>
                    @endif
                </a>
                <a href="{{ route('solicitudes.index', ['prioridad' => 'alta']) }}"
                   class="nav-link {{ request('prioridad') === 'alta' ? 'nav-link-activo' : '' }}">
                    <i data-lucide="triangle-alert" class="size-4"></i> Urgentes
                    @if ($menuUrgentes)
                        <span class="ml-auto rounded-md bg-red-100 px-1.5 text-xs font-medium text-red-700">{{ $menuUrgentes }}</span>
                    @endif
                </a>
                <a href="{{ route('solicitudes.create') }}"
                   class="nav-link {{ request()->routeIs('solicitudes.create') ? 'nav-link-activo' : '' }}">
                    <i data-lucide="file-plus-2" class="size-4"></i> Formulario público
                </a>
            </div>

            <div>
                <p class="px-3 pb-1.5 text-xs font-medium text-neutral-500">Áreas</p>
                @foreach ($menuAreas as $a)
                    <a href="{{ route('solicitudes.index', ['area' => $a->slug]) }}"
                       class="nav-link {{ request('area') === $a->slug ? 'nav-link-activo' : '' }}">
                        <span class="size-2 rounded-full bg-{{ $a->color }}-500"></span>
                        <span class="truncate">{{ $a->nombre }}</span>
                        @if ($a->pendientes_count)
                            <span class="ml-auto text-xs text-neutral-400">{{ $a->pendientes_count }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <div>
                <p class="px-3 pb-1.5 text-xs font-medium text-neutral-500">Integraciones</p>
                <a href="{{ url('/api/solicitudes') }}" target="_blank" class="nav-link">
                    <i data-lucide="webhook" class="size-4"></i> API REST
                    <i data-lucide="arrow-up-right" class="ml-auto size-3.5 text-neutral-400"></i>
                </a>
            </div>
        </nav>

        {{-- Estado del motor de IA --}}
        <div class="mt-3 flex items-center gap-3 rounded-lg border border-neutral-200 bg-white p-2.5 shadow-xs">
            <span class="grid size-9 place-items-center rounded-full {{ $motorIA === 'reglas' ? 'bg-neutral-100 text-neutral-500' : 'bg-gradient-to-br from-violet-500 to-indigo-600 text-white' }}">
                <i data-lucide="{{ $motorIA === 'reglas' ? 'cpu' : 'brain-circuit' }}" class="size-4"></i>
            </span>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate text-sm font-medium">{{ $motorIA === 'reglas' ? 'Modo reglas' : $motorIA }}</span>
                <span class="flex items-center gap-1.5 text-xs text-neutral-500">
                    <span class="size-1.5 rounded-full {{ $motorIA === 'reglas' ? 'bg-neutral-400' : 'bg-emerald-500' }}"></span>
                    {{ $motorIA === 'reglas' ? 'IA no configurada' : 'Motor de IA activo' }}
                </span>
            </span>
        </div>
    </aside>

    {{-- ============ CONTENIDO ============ --}}
    <div class="flex min-w-0 flex-1 flex-col lg:py-2 lg:pr-2">
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden bg-white lg:rounded-xl lg:border lg:border-neutral-200 lg:shadow-xs">

            <header class="flex h-14 shrink-0 items-center gap-3 border-b border-neutral-200 px-4">
                <button type="button" onclick="alternarMenu()" class="grid size-8 place-items-center rounded-md hover:bg-neutral-100 lg:hidden" aria-label="Abrir menú">
                    <i data-lucide="panel-left" class="size-4"></i>
                </button>
                <span class="hidden size-8 place-items-center text-neutral-500 lg:grid"><i data-lucide="panel-left" class="size-4"></i></span>
                <div class="h-5 w-px bg-neutral-200"></div>
                <h1 class="truncate text-sm font-medium">@yield('titulo', 'Panel')</h1>

                <div class="ml-auto flex items-center gap-2">
                    <form action="{{ route('solicitudes.index') }}" class="relative hidden md:block">
                        <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-neutral-400"></i>
                        <input name="q" value="{{ request('q') }}" placeholder="Buscar solicitudes…" class="input w-64 rounded-full bg-neutral-50 pr-12 pl-9 shadow-none">
                        <kbd class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 rounded border border-neutral-200 bg-white px-1.5 text-[10px] text-neutral-500">Enter</kbd>
                    </form>
                    <a href="{{ route('solicitudes.index', ['prioridad' => 'alta']) }}" class="relative grid size-9 place-items-center rounded-full hover:bg-neutral-100" title="Urgentes pendientes">
                        <i data-lucide="bell" class="size-4"></i>
                        @if ($menuUrgentes)
                            <span class="absolute top-2 right-2 size-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                        @endif
                    </a>
                    <a href="{{ route('solicitudes.create') }}" class="btn-primary rounded-full">
                        <i data-lucide="plus" class="size-4"></i> <span class="hidden sm:inline">Nueva solicitud</span>
                    </a>
                </div>
            </header>

            <main class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                @if (session('ok'))
                    <div class="mb-5 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <i data-lucide="circle-check" class="size-4"></i> {{ session('ok') }}
                    </div>
                @endif

                @yield('contenido')
            </main>
        </div>
    </div>
</div>

<script>
    function alternarMenu() {
        document.getElementById('menu').classList.toggle('-translate-x-full');
        document.getElementById('velo').classList.toggle('hidden');
    }
    window.lucide && lucide.createIcons();
</script>
</body>
</html>
