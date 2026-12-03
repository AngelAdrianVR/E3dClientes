<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Base URL del ERP
    |--------------------------------------------------------------------------
    | El portal comparte la base de datos y el almacenamiento de archivos con
    | la intranet del ERP. Los archivos (imágenes de productos, diseños, etc.)
    | se sirven desde esta URL.
    */
    'media_base_url' => rtrim(env('PORTAL_MEDIA_BASE_URL', 'https://intranetemblems3d.dtw.com.mx'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Usuarios que reciben notificaciones de dirección
    |--------------------------------------------------------------------------
    */
    'direction_user_ids' => array_filter(array_map('intval', explode(',', env('PORTAL_DIRECTION_USER_IDS', '2,3')))),

    /*
    |--------------------------------------------------------------------------
    | Estados del ERP
    |--------------------------------------------------------------------------
    */
    'quote_pending_status' => 'Esperando respuesta',
    'quote_accepted_status' => 'Aceptada',
    'quote_rejected_status' => 'Rechazada',

    'design_visible_order_statuses' => ['Autorizada', 'En proceso', 'Terminada'],
    'sale_in_progress_statuses' => ['Autorizada', 'En Producción', 'Preparando Envío'],

];
