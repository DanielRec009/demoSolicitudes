<?php

namespace App\Providers;

use App\Models\Area;
use App\Models\Solicitud;
use App\Services\ClasificadorIA;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Datos del menú lateral y del encabezado, disponibles en todas las páginas.
        View::composer(['layouts.app', 'solicitudes.*'], function ($view) {
            $view->with([
                'menuAreas' => Area::withCount(['solicitudes as pendientes_count' => fn ($q) => $q->where('estado', '!=', 'respondida')])
                    ->orderBy('nombre')
                    ->get(),
                'menuNuevas' => Solicitud::where('estado', 'nueva')->count(),
                'menuUrgentes' => Solicitud::where('prioridad', 'alta')->where('estado', '!=', 'respondida')->count(),
                'motorIA' => app(ClasificadorIA::class)->nombreProveedor(),
            ]);
        });
    }
}
