<?php

// Traducción parcial: las claves que faltan se resuelven con el inglés (fallback).
return [
    'between' => ['numeric' => 'El campo :attribute debe estar entre :min y :max.', 'string' => 'El campo :attribute debe tener entre :min y :max caracteres.'],
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña es incorrecta.',
    'different' => 'El campo :attribute debe ser distinto de :other.',
    'email' => 'El campo :attribute debe ser un correo electrónico válido.',
    'enum' => 'El valor seleccionado en :attribute no es válido.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => ['string' => 'El campo :attribute no puede superar :max caracteres.', 'numeric' => 'El campo :attribute no puede ser mayor que :max.'],
    'min' => ['string' => 'El campo :attribute debe tener al menos :min caracteres.', 'numeric' => 'El campo :attribute debe ser al menos :min.'],
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ya existe un registro con este :attribute.',
    'url' => 'El campo :attribute debe ser una URL válida.',
    'password' => [
        'letters' => 'El campo :attribute debe contener al menos una letra.',
        'numbers' => 'El campo :attribute debe contener al menos un número.',
    ],
    'attributes' => [
        'name' => 'nombre', 'username' => 'nombre de usuario', 'login' => 'usuario o correo', 'email' => 'correo electrónico', 'password' => 'contraseña', 'current_password' => 'contraseña actual',
        'code' => 'código', 'reason' => 'motivo', 'role' => 'rol', 'locale' => 'idioma', 'description' => 'descripción',
        'app_url' => 'URL de la aplicación', 'db_host' => 'servidor', 'db_port' => 'puerto', 'db_database' => 'base de datos',
        'db_username' => 'usuario de la base de datos', 'db_password' => 'contraseña de la base de datos',
        'mail_host' => 'servidor SMTP', 'mail_port' => 'puerto', 'mail_from_address' => 'remitente',
    ],
];
