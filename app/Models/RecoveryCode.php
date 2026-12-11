<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecoveryCode extends Model
{
    protected $fillable = ['code_hash', 'used_at'];

    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }

    public static function hash(string $code): string
    {
        return hash_hmac('sha256', strtoupper(preg_replace('/[\s-]+/', '', $code)), config('app.key'));
    }

    /** Sustituye los códigos del usuario y devuelve los nuevos en claro (se muestran una sola vez). */
    public static function regenerate(User $user): array
    {
        $user->recoveryCodes()->delete();
        $codes = [];
        for ($i = 0; $i < config('biblioteca.recovery_codes'); $i++) {
            $raw = strtoupper(bin2hex(random_bytes(5)));
            $codes[] = substr($raw, 0, 5).'-'.substr($raw, 5);
            $user->recoveryCodes()->create(['code_hash' => self::hash($raw)]);
        }

        return $codes;
    }

    /** Consume un código válido (un solo uso). */
    public static function consume(User $user, string $input): bool
    {
        $row = $user->recoveryCodes()->whereNull('used_at')->where('code_hash', self::hash($input))->first();
        if (! $row) {
            return false;
        }

        return $row->update(['used_at' => now()]);
    }
}
