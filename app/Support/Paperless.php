<?php

namespace App\Support;

use App\Models\Setting;

/** Enlace con una instalación propia de Paperless-ngx (solo URL base; no se llama a su API). */
class Paperless
{
    public static function baseUrl(): ?string
    {
        $url = trim((string) Setting::get('paperless_url'));

        return $url !== '' && preg_match('#^https?://#i', $url) ? rtrim($url, '/') : null;
    }
}
