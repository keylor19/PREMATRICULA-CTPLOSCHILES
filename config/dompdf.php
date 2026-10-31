<?php

return [

    'font_dir' => storage_path('fonts/'),

    'options' => [
        'font_height_ratio' => 1.1,
        'isHtml5ParserEnabled' => true,
        // Los PDF solo usan imágenes locales de public/ y fuentes de storage/:
        // sin acceso remoto (evita SSRF) y sin poder leer otros archivos del
        // proyecto como .env.
        'isRemoteEnabled' => false,
        'defaultFont' => 'DejaVu Sans',
        'chroot' => [realpath(public_path()), storage_path('fonts')],
    ],

];

