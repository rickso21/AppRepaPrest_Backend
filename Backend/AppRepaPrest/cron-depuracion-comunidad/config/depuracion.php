
<?php

return [
    'programada' => env('DEPURACION_PROGRAMADA', false),
    'eliminacion_habilitada' => env('DEPURACION_ELIMINACION_HABILITADA', false),

    'base_datos' => [
        'nombre' => env('DEPURACION_DB_DATABASE', ''),
        'host' => env('DEPURACION_DB_HOST', ''),
    ],

    'directorios' => [
        'Audios' => env(
            'DEPURACION_AUDIO_PATH',
            storage_path('app/depuracion-pruebas/audio/publish')
        ),
        'Imágenes de grupos' => env(
            'DEPURACION_GRUPOS_PATH',
            storage_path('app/depuracion-pruebas/img/group')
        ),
        'Imágenes de publicaciones' => env(
            'DEPURACION_PUBLICACIONES_PATH',
            storage_path('app/depuracion-pruebas/img/publish')
        ),
    ],
];
