<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class MailSettings
{
    /** Aplica a la configuración de Laravel el SMTP guardado desde el panel. */
    public static function apply(): void
    {
        try {
            $host = Setting::get('mail_host');
            if (! $host) {
                return;
            }
            $password = Setting::get('mail_password');
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $host,
                'mail.mailers.smtp.port' => (int) Setting::get('mail_port', '587'),
                'mail.mailers.smtp.scheme' => Setting::get('mail_scheme', 'smtp'),
                'mail.mailers.smtp.username' => Setting::get('mail_username'),
                'mail.mailers.smtp.password' => $password ? Crypt::decryptString($password) : null,
                'mail.from.address' => Setting::get('mail_from_address') ?: config('mail.from.address'),
                'mail.from.name' => Setting::get('mail_from_name') ?: config('mail.from.name'),
            ]);
        } catch (Throwable) {
            // Base de datos aún no disponible (instalación) o clave cambiada.
        }
    }
}
