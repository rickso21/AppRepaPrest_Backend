<?php

namespace App\Services;

use FilesystemIterator;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

class DepuracionArchivosService
{
    private function directorios(): array
    {
        $configurados = config('depuracion.directorios', []);

        $local = storage_path('app/depuracion-pruebas');
        $ubuntu = '/var/www/AppRepaPrest_Backend/Backend/AppRepaPrest/public';

        $rutasPermitidas = [];

        foreach ([$local, $ubuntu] as $base) {
            $rutasPermitidas[] = [
                'Audios' => $base . '/audio/publish',
                'Imágenes de grupos' => $base . '/img/group',
                'Imágenes de publicaciones' => $base . '/img/publish',
            ];
        }

        if (
            !is_array($configurados) ||
            array_keys($configurados) !== [
                'Audios',
                'Imágenes de grupos',
                'Imágenes de publicaciones',
            ]
        ) {
            throw new RuntimeException(
                'La configuración de directorios es inválida.'
            );
        }

        $coincide = false;

        foreach ($rutasPermitidas as $grupo) {
            $valido = true;

            foreach ($grupo as $nombre => $esperada) {
                $configurada = $configurados[$nombre];

                if (
                    !is_string($configurada) ||
                    rtrim(str_replace('\\', '/', $configurada), '/') !==
                    rtrim(str_replace('\\', '/', $esperada), '/')
                ) {
                    $valido = false;
                    break;
                }
            }

            if ($valido) {
                $coincide = true;
                break;
            }
        }

        if (!$coincide) {
            throw new RuntimeException(
                'Los directorios no coinciden con un entorno autorizado.'
            );
        }

        $directorios = [];

        foreach ($configurados as $nombre => $ruta) {
            $actual = $ruta;

            while (true) {
                if (is_link($actual)) {
                    throw new RuntimeException(
                        "Ruta simbólica no permitida: {$nombre}"
                    );
                }

                $padre = dirname($actual);

                if ($padre === $actual) {
                    break;
                }

                $actual = $padre;
            }

            $real = realpath($ruta);

            if ($real === false || !is_dir($real)) {
                throw new RuntimeException(
                    "Directorio inexistente: {$nombre}"
                );
            }

            $directorios[$nombre] = $real;
        }

        if (count(array_unique($directorios)) !== 3) {
            throw new RuntimeException('Existen directorios duplicados.');
        }

        return $directorios;
    }

    private function explorar(string $directorio): array
    {
        $archivos = [];
        $carpetas = [];

        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directorio,
                FilesystemIterator::SKIP_DOTS
            ),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterador as $elemento) {
            $ruta = $elemento->getPathname();

            if ($elemento->isLink()) {
                throw new RuntimeException(
                    "Enlace simbólico no permitido: {$ruta}"
                );
            }

            $real = realpath($ruta);

            if (
                $real === false ||
                !str_starts_with(
                    $real,
                    $directorio . DIRECTORY_SEPARATOR
                )
            ) {
                throw new RuntimeException(
                    "Elemento fuera del directorio: {$ruta}"
                );
            }

            if ($elemento->isDir()) {
                $carpetas[] = $ruta;
            } elseif ($elemento->isFile()) {
                $archivos[] = $ruta;
            } else {
                throw new RuntimeException(
                    "Tipo de archivo no permitido: {$ruta}"
                );
            }
        }

        return [
            'archivos' => $archivos,
            'carpetas' => $carpetas,
        ];
    }

    public function validarDirectorios(): void
    {
        foreach ($this->directorios() as $ruta) {
            $this->explorar($ruta);
        }
    }

    public function obtenerResumen(): array
    {
        $resumen = [];

        foreach ($this->directorios() as $nombre => $ruta) {
            $contenido = $this->explorar($ruta);

            $resumen[] = [
                'directorio' => $nombre,
                'archivos' => count($contenido['archivos']),
                'carpetas' => count($contenido['carpetas']),
            ];
        }

        return $resumen;
    }

    public function depurar(): array
    {
        $directorios = $this->directorios();
        $contenidos = [];

        foreach ($directorios as $nombre => $ruta) {
            $contenidos[$nombre] = $this->explorar($ruta);
        }

        $resumen = [];

        foreach ($directorios as $nombre => $ruta) {
            $eliminados = 0;
            $carpetasEliminadas = 0;

            foreach ($contenidos[$nombre]['archivos'] as $archivo) {
                $real = realpath($archivo);

                if (
                    is_link($archivo) ||
                    $real === false ||
                    !str_starts_with(
                        $real,
                        $ruta . DIRECTORY_SEPARATOR
                    )
                ) {
                    throw new RuntimeException(
                        "Archivo no autorizado: {$archivo}"
                    );
                }

                if (!File::delete($archivo)) {
                    throw new RuntimeException(
                        "No se pudo eliminar: {$archivo}"
                    );
                }

                $eliminados++;
            }

            foreach ($contenidos[$nombre]['carpetas'] as $carpeta) {
                if (
                    is_link($carpeta) ||
                    !is_dir($carpeta) ||
                    !rmdir($carpeta)
                ) {
                    throw new RuntimeException(
                        "No se pudo eliminar la carpeta: {$carpeta}"
                    );
                }

                $carpetasEliminadas++;
            }

            $resumen[] = [
                'directorio' => $nombre,
                'archivos' => $eliminados,
                'carpetas' => $carpetasEliminadas,
            ];
        }

        return $resumen;
    }
}
