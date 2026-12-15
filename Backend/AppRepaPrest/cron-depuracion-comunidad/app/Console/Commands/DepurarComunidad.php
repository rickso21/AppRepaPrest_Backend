<?php

namespace App\Console\Commands;

use App\Services\DepuracionArchivosService;
use App\Services\DepuracionComunidadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class DepurarComunidad extends Command
{
    protected $signature = 'comunidad:depurar
                            {--dry-run : Simula la depuración}
                            {--force : Autoriza la eliminación real}';

    protected $description = 'Depura publicaciones, comentarios, reacciones y archivos';

    public function handle(
        DepuracionComunidadService $depuracion,
        DepuracionArchivosService $archivos
    ): int {
        $simulacion = (bool) $this->option('dry-run');
        $forzar = (bool) $this->option('force');

        if ($simulacion === $forzar) {
            $this->error('Utiliza --dry-run o --force, pero no ambos.');
            return self::FAILURE;
        }

        if (
            !$simulacion &&
            !config('depuracion.eliminacion_habilitada', false)
        ) {
            $this->error('La eliminación real está deshabilitada.');
            return self::FAILURE;
        }

        $fase = 'validacion';

        try {
            $depuracion->validarConexion();
            $archivos->validarDirectorios();

            if ($simulacion) {
                $this->warn('MODO SIMULACIÓN');

                $resumenBD = $depuracion->obtenerResumen();
                $resumenArchivos = $archivos->obtenerResumen();
            } else {
                $this->warn('MODO ELIMINACIÓN REAL');

                $fase = 'base_de_datos';
                $resumenBD = $depuracion->depurar();

                $fase = 'archivos';
                $resumenArchivos = $archivos->depurar();
            }

            $this->newLine();
            $this->info('REGISTROS MYSQL');

            $this->table(
                ['Tabla', 'Registros'],
                [
                    ['Publicaciones', $resumenBD['publicaciones']],
                    ['Comentarios', $resumenBD['comentarios']],
                    ['Reacciones', $resumenBD['reacciones']],
                ]
            );

            $this->newLine();
            $this->info('ARCHIVOS');

            $this->table(
                ['Directorio', 'Archivos', 'Subcarpetas'],
                array_map(
                    fn(array $item) => [
                        $item['directorio'],
                        $item['archivos'],
                        $item['carpetas'],
                    ],
                    $resumenArchivos
                )
            );

            Log::info('Depuración de comunidad finalizada', [
                'simulacion' => $simulacion,
                'base_datos' => $resumenBD,
                'archivos' => $resumenArchivos,
            ]);

            $this->info('Proceso finalizado correctamente.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Error en depuración de comunidad', [
                'simulacion' => $simulacion,
                'fase' => $fase,
                'error' => $e->getMessage(),
            ]);

            $this->error(
                "Error durante {$fase}: {$e->getMessage()}"
            );

            if (!$simulacion && $fase === 'archivos') {
                $this->warn(
                    'La base de datos ya pudo haber sido depurada. ' .
                        'Revisa los logs y los archivos restantes.'
                );
            }

            return self::FAILURE;
        }
    }
}
