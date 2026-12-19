<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['medium', 'digital_source', 'digital_location', 'file_format', 'location_id', 'condition', 'availability', 'acquired_on', 'acquired_from', 'price', 'currency', 'acquisition_method', 'current_value', 'signature', 'inventory_number', 'barcode', 'inscription', 'notes'])]
class Copy extends Model
{
    use SoftDeletes;

    public const CONDITIONS = ['new', 'good', 'fair', 'poor'];

    public const MEDIA = ['physical', 'digital'];

    /** Dónde está el archivo: ruta de texto, enlace, documento de Paperless-ngx o subido al servidor. */
    public const SOURCES = ['path', 'url', 'paperless', 'upload'];

    public const METHODS = ['purchase', 'gift', 'inheritance', 'exchange', 'loan_in', 'other'];

    protected function casts(): array
    {
        return ['acquired_on' => 'date', 'price' => 'decimal:2', 'current_value' => 'decimal:2'];
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function openLoan(): HasOne
    {
        return $this->hasOne(Loan::class)->whereNull('returned_on');
    }

    public function isDigital(): bool
    {
        return $this->medium === 'digital';
    }

    /** Enlace para abrir el archivo, si lo hay (las rutas de texto son solo referencia). */
    public function digitalLink(?int $libraryId = null): ?string
    {
        return match ($this->digital_source) {
            'url' => preg_match('#^https?://#i', (string) $this->digital_location) ? $this->digital_location : null,
            'paperless' => ($base = \App\Support\Paperless::baseUrl()) && ctype_digit((string) $this->digital_location)
                ? $base.'/documents/'.$this->digital_location.'/details' : null,
            'upload' => $this->file_path ? route('copies.file', [$libraryId ?? $this->library_id, $this->id]) : null,
            default => null,
        };
    }
}
