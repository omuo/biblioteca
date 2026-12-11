<?php

namespace App\Support;

class Installation
{
    public static function lockPath(): string
    {
        return config('biblioteca.lock_path');
    }

    public static function isInstalled(): bool
    {
        return is_file(self::lockPath());
    }

    /** Crea el bloqueo de forma atómica. Falla si ya existe. */
    public static function acquire(): bool
    {
        $dir = dirname(self::lockPath());
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $h = @fopen(self::lockPath(), 'x');
        if ($h === false) {
            return false;
        }
        fwrite($h, gmdate('c')."\n");
        fclose($h);

        return true;
    }

    public static function release(): void
    {
        @unlink(self::lockPath());
    }

    /** @return array<string, bool> */
    public static function requirements(): array
    {
        $checks = ['php' => version_compare(PHP_VERSION, '8.3.0', '>=')];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'curl'] as $ext) {
            $checks['ext-'.$ext] = extension_loaded($ext);
        }
        foreach (['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $checks['writable:'.$dir] = is_writable(base_path($dir));
        }
        $env = base_path('.env');
        $checks['writable:.env'] = is_file($env) ? is_writable($env) : is_writable(base_path());

        return $checks;
    }
}
