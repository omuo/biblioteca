<?php

namespace App\Models;

use App\Enums\LibraryRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'locale', 'is_super_admin', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'remember_token', 'totp_secret'])]
class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $attributes = [
        'locale' => 'es',
        'is_super_admin' => false,
        'is_active' => true,
        'must_change_password' => false,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'totp_secret' => 'encrypted',
            'totp_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function libraries(): BelongsToMany
    {
        return $this->belongsToMany(Library::class)->withPivot('role')->withTimestamps();
    }

    public function recoveryCodes(): HasMany
    {
        return $this->hasMany(RecoveryCode::class);
    }

    public function roleIn(Library|int $library): ?LibraryRole
    {
        $id = $library instanceof Library ? $library->id : $library;
        $role = $this->libraries()->where('libraries.id', $id)->first()?->pivot->role;

        return $role ? LibraryRole::from($role) : null;
    }

    public function hasTotp(): bool
    {
        return $this->totp_secret !== null && $this->totp_confirmed_at !== null;
    }

    /**
     * TOTP es obligatorio para todos, salvo que el administrador haya relajado
     * el ajuste para quienes solo son lectores (ajuste "totp_required_readers").
     */
    public function requiresTotp(): bool
    {
        if ($this->hasTotp() || $this->is_super_admin) {
            return true;
        }
        if (Setting::bool('totp_required_readers', true)) {
            return true;
        }
        $roles = $this->libraries()->pluck('library_user.role');

        return $roles->isEmpty() || $roles->contains(fn ($r) => $r !== LibraryRole::Reader->value);
    }

    public function resetTotp(): void
    {
        $this->forceFill(['totp_secret' => null, 'totp_confirmed_at' => null, 'totp_last_step' => null])->save();
        $this->recoveryCodes()->delete();
    }

    public function isLastActiveSuperAdmin(): bool
    {
        return $this->is_super_admin && $this->is_active
            && ! static::where('is_super_admin', true)->where('is_active', true)->where('id', '!=', $this->id)->exists();
    }
}
