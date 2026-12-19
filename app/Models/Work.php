<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use App\Support\Languages;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'original_title', 'subtitle', 'summary', 'series', 'series_volume', 'language', 'pending', 'issn', 'genre', 'original_language', 'first_published', 'dewey', 'udc', 'country', 'audience', 'awards', 'contents'])]
class Work extends Model
{
    use SoftDeletes;

    public const KINDS = ['book', 'magazine', 'map'];

    protected function casts(): array
    {
        return ['pending' => 'boolean'];
    }

    /** El idioma se guarda siempre como código ISO 639-1 de 2 letras (spa, «Español»… → es). */
    protected function language(): Attribute
    {
        return Attribute::make(set: fn (?string $v) => Languages::normalize($v));
    }

    protected function originalLanguage(): Attribute
    {
        return Attribute::make(set: fn (?string $v) => Languages::normalize($v));
    }

    public function editions(): HasMany
    {
        return $this->hasMany(Edition::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class)->orderBy('position');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** Texto "Autor 1, Autor 2" (solo autores; si no hay, el resto). */
    public function creditLine(): string
    {
        $c = $this->contributions->loadMissing('person');
        $authors = $c->where('role', 'author');
        $list = $authors->isNotEmpty() ? $authors : $c;

        return $list->pluck('person.name')->unique()->implode(', ');
    }
}
