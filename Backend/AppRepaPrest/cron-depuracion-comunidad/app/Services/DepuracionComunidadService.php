<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class DepuracionComunidadService
{
    public function validarConexion(): void
    {
        $conexion = DB::connection();

        $baseActual = $conexion->getDatabaseName();
        $hostActual = $conexion->getConfig('host');

        $basePermitida = config('depuracion.base_datos.nombre');
        $hostPermitido = config('depuracion.base_datos.host');

        if (
            $conexion->getDriverName() !== 'mysql' ||
            !is_string($basePermitida) ||
            $basePermitida === '' ||
            !is_string($hostPermitido) ||
            $hostPermitido === '' ||
            $baseActual !== $basePermitida ||
            $hostActual !== $hostPermitido
        ) {
            throw new RuntimeException(
                'La conexión MySQL no coincide con la base de datos autorizada.'
            );
        }
    }

    public function obtenerResumen(): array
    {
        $this->validarConexion();

        return [
            'publicaciones' => DB::table('tbl_post')->count(),
            'comentarios' => DB::table('tbl_comments')->count(),
            'reacciones' => DB::table('tbl_post_reactions')->count(),
        ];
    }

    public function depurar(): array
    {
        $this->validarConexion();

        return DB::transaction(function () {
            $resumen = $this->obtenerResumen();

            DB::table('tbl_post')->delete();

            return $resumen;
        }, 3);
    }
}
