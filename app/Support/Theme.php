<?php

namespace App\Support;

use App\Models\Setting;
use Throwable;

/** Color del tema de la interfaz, elegido por el administrador en Ajustes. */
class Theme
{
    public const ALL = ['indigo', 'green', 'teal', 'rose', 'orange', 'slate'];

    public static function current(): string
    {
        try {
            $v = Setting::get('theme');
        } catch (Throwable) {
            return 'indigo'; // p. ej. antes de instalar, sin tabla de ajustes
        }

        return in_array($v, self::ALL, true) ? $v : 'indigo';
    }
}
