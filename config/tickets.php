<?php

return [
    // Disco donde se guardan las fotos (privado). 'local' = storage/app/private. Puede ser 's3'.
    'disk' => env('TICKETS_DISK', 'local'),
    'directory' => 'tickets',

    // Archivo
    'max_kb' => 10240,
    'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    'max_pixels' => 40_000_000,       // protege la memoria del hosting
    'store_max_side' => 1600,         // la copia guardada se reduce a este lado mayor
    'store_quality' => 82,

    // Legibilidad
    'min_width' => 480,
    'min_height' => 640,
    'min_file_kb' => 30,
    'blur_review_below' => 150.0,     // varianza del Laplaciano (imagen normalizada a 640 px de ancho)
    'blur_fail_below' => 60.0,

    // Duplicados por hash perceptual (distancia de Hamming sobre 1024 bits)
    'phash_fail_max' => 64,           // de 1024 bits: misma imagen recomprimida o recortada
    'phash_review_max' => 80,         // parecida: Revisar

    // Metadatos
    'exif_editing_software' => [
        'photoshop', 'gimp', 'canva', 'snapseed', 'lightroom', 'picsart', 'pixlr', 'affinity',
        'paint.net', 'photopea', 'fotor', 'facetune', 'adobe', 'corel', 'sketch', 'figma',
    ],
    'exif_max_age_days' => 90,        // foto tomada hace mÃ¡s de esto respecto al envÃ­o => Revisar

    // ReenvÃ­os
    'max_resubmits' => 2,
    'resubmit_link_days' => (int) env('RESUBMIT_LINK_DAYS', 7),
    'status_link_days_after_event' => 60,

    // Lector de texto opcional (OCR): null | tesseract
    'reader' => env('TICKET_READER', 'null'),
    'tesseract_path' => env('TESSERACT_PATH', 'tesseract'),

    // Cruce con ventas: null | csv
    'sales_lookup' => env('SALES_LOOKUP', 'csv'),

    // Anti-spam
    'rate_register_per_hour' => (int) env('RATE_REGISTER_PER_HOUR', 10), // registros/reenvíos por IP por hora
    'min_form_seconds' => (int) env('MIN_FORM_SECONDS', 3),
    'turnstile_site_key' => env('TURNSTILE_SITE_KEY'),
    'turnstile_secret' => env('TURNSTILE_SECRET'),

    'maintenance_token' => env('MAINTENANCE_TOKEN'),
];
