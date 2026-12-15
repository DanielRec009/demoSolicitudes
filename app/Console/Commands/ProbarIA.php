<?php

namespace App\Console\Commands;

use App\Services\ClasificadorIA;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProbarIA extends Command
{
    protected $signature = 'ia:probar';

    protected $description = 'Prueba la conexión con el proveedor de IA configurado';

    public function handle(ClasificadorIA $clasificador): int
    {
        $this->info('Proveedor: '.$clasificador->nombreProveedor());

        if ($clasificador->proveedor() === 'reglas') {
            $this->warn('No hay IA configurada (falta la clave o IA_PROVEEDOR=reglas).');

            return self::FAILURE;
        }

        $this->line('Enviando un mensaje de prueba…');
        $inicio = microtime(true);

        $resultado = $clasificador->analizar(
            'Hola, quiero donar $100 y también ser voluntario los sábados. Mi teléfono es 7012-3456.',
            'Prueba',
            'Usuario de Prueba',
            ['donaciones' => 'Donaciones', 'voluntariado' => 'Voluntariado', 'atencion-general' => 'Atención General'],
        );

        $segundos = round(microtime(true) - $inicio, 1);

        if ($resultado['procesado_por'] !== 'ia') {
            $this->error("La IA no respondió ({$segundos} s). Revisa storage/logs/laravel.log para ver el error.");

            return self::FAILURE;
        }

        $this->info("✓ La IA respondió en {$segundos} s");
        $this->table(['Campo', 'Valor'], [
            ['Área', $resultado['area']],
            ['Prioridad', $resultado['prioridad']],
            ['Resumen', $resultado['resumen']],
        ]);

        return self::SUCCESS;
    }
}
