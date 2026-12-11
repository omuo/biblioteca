<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['isbn', 'publisher', 'place', 'published', 'edition_number', 'format', 'pages', 'dimensions', 'cover_path', 'cover_url', 'notes'])]
class Edition extends Model
{
    use SoftDeletes;

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class)->withTrashed();
    }

    public function copies(): HasMany
    {
        return $this->hasMany(Copy::class);
    }

    public function label(): string
    {
        return collect([$this->publisher, $this->published, $this->edition_number])->filter()->implode(' · ') ?: __('catalog.edition.unnamed');
    }
}
