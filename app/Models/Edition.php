<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['isbn', 'publisher', 'place', 'published', 'edition_number', 'volume', 'issue_number', 'scale', 'area', 'sheet_number', 'format', 'pages', 'dimensions', 'illustrations', 'weight_g', 'printing', 'legal_deposit', 'binding', 'oclc', 'lccn', 'url', 'cover_path', 'cover_url', 'notes'])]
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

    /** «1:25.000» a partir del divisor guardado. */
    public function scaleLabel(): ?string
    {
        return $this->scale ? '1:'.number_format((int) $this->scale, 0, ',', '.') : null;
    }

    public function label(): string
    {
        if ($this->work?->kind === 'magazine') {
            return collect([
                $this->volume ? __('catalog.volume_short', ['v' => $this->volume]) : null,
                $this->issue_number ? __('catalog.issue_short', ['n' => $this->issue_number]) : null,
                $this->published,
            ])->filter()->implode(' · ') ?: __('catalog.edition.unnamed');
        }

        if ($this->work?->kind === 'map') {
            return collect([
                $this->sheet_number ? __('catalog.sheet_short', ['n' => $this->sheet_number]) : null,
                $this->scaleLabel(),
                $this->published,
            ])->filter()->implode(' · ') ?: __('catalog.edition.unnamed');
        }

        return collect([$this->publisher, $this->published, $this->edition_number])->filter()->implode(' · ') ?: __('catalog.edition.unnamed');
    }
}
