<?php

namespace App\Support;

class EnvWriter
{
    /** @param array<string, string|null> $values */
    public static function set(array $values, ?string $path = null, ?string $example = null): void
    {
        $path ??= base_path('.env');
        if (! is_file($path)) {
            $example ??= base_path('.env.example');
            file_put_contents($path, is_file($example) ? file_get_contents($example) : '');
        }
        $content = file_get_contents($path);
        foreach ($values as $key => $value) {
            $line = $key.'='.self::format((string) $value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            if (preg_match($pattern, $content)) {
                $content = preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $content);
            } else {
                $content = rtrim($content, "\n")."\n".$line."\n";
            }
        }
        file_put_contents($path, $content, LOCK_EX);
    }

    private static function format(string $v): string
    {
        if ($v === '' || preg_match('/^[A-Za-z0-9_.\/:@-]+$/', $v)) {
            return $v;
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $v).'"';
    }

    /** Genera APP_KEY en .env si falta (se llama antes de arrancar Laravel). */
    public static function ensureAppKey(string $basePath): void
    {
        if (! empty($_ENV['APP_KEY']) || ! empty(getenv('APP_KEY'))) {
            return;
        }
        $path = $basePath.'/.env';
        $current = is_file($path) ? file_get_contents($path) : '';
        if (preg_match('/^APP_KEY=(.+)$/m', $current)) {
            return;
        }
        if (! is_file($path) && ! is_writable($basePath)) {
            return;
        }
        if (is_file($path) && ! is_writable($path)) {
            return;
        }
        $key = 'base64:'.base64_encode(random_bytes(32));
        self::set(['APP_KEY' => $key], $path, $basePath.'/.env.example');
        $_ENV['APP_KEY'] = $_SERVER['APP_KEY'] = $key;
        putenv('APP_KEY='.$key);
    }
}
