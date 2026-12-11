<?php

return [
    // Idiomas de interfaz disponibles.
    'locales' => ['es' => 'Español', 'en' => 'English'],

    // Fichero que marca la instalación como terminada y bloquea el asistente.
    'lock_path' => storage_path('app/private/installed.lock'),

    // Conexión que usa el asistente para crear la base de datos.
    'install_connection' => 'mariadb',

    'recovery_codes' => 10,
    'password_min_length' => 12,
    'totp_issuer' => env('APP_NAME', 'Biblioteca'),
];
