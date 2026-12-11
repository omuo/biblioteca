<?php

namespace App\Support;

class Isbn
{
    /** Quita guiones y espacios; devuelve null si no hay nada. */
    public static function clean(?string $value): ?string
    {
        $v = strtoupper(preg_replace('/[\s\-]/', '', (string) $value));

        return $v === '' ? null : $v;
    }

    public static function isValid(string $isbn): bool
    {
        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $sum += ($isbn[$i] === 'X' ? 10 : (int) $isbn[$i]) * (10 - $i);
            }

            return $sum % 11 === 0;
        }
        if (preg_match('/^\d{13}$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += (int) $isbn[$i] * ($i % 2 ? 3 : 1);
            }

            return (10 - $sum % 10) % 10 === (int) $isbn[12];
        }

        return false;
    }

    /** Normaliza a ISBN-13 (para detectar duplicados entre ISBN-10 e ISBN-13). */
    public static function to13(string $isbn): string
    {
        if (strlen($isbn) !== 10) {
            return $isbn;
        }
        $core = '978'.substr($isbn, 0, 9);
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $core[$i] * ($i % 2 ? 3 : 1);
        }

        return $core.((10 - $sum % 10) % 10);
    }
}
