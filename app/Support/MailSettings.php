<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class MailSettings
{
    /** Longitud de la contraseña guardada (para detectar autorrelleno del navegador), o null. */
    public static function storedPasswordLength(): ?int
    {
        try {
            $p = Setting::get('mail_password');

            return $p ? mb_strlen(Crypt::decryptString($p)) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Mensaje de error legible (solo para administradores), sin la contraseña SMTP. */
    public static function describe(Throwable $e): string
    {
        $msg = $e::class.': '.$e->getMessage();
        $password = config('mail.mailers.smtp.password');
        if ($password) {
            $msg = str_replace($password, '***', $msg);
        }

        return mb_substr(trim(preg_replace('/\s+/', ' ', $msg)), 0, 600);
    }

    /** Resumen de lo que se está usando realmente, para el diagnóstico. */
    public static function summary(): string
    {
        $c = config('mail.mailers.smtp');

        return sprintf('%s:%s (%s) · usuario «%s» · contraseña de %d caracteres',
            $c['host'] ?? '?', $c['port'] ?? '?', $c['scheme'] ?? 'smtp', $c['username'] ?? '', mb_strlen((string) ($c['password'] ?? '')));
    }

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
