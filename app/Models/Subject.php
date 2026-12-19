<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Término de un tesauro de materias (propio o tomado de un vocabulario externo), con término genérico (TG). */
#[Fillable(['name', 'scheme', 'code', 'note', 'parent_id'])]
class Subject extends Model
{
    /** Vocabularios admitidos; «own» es el tesauro propio de la biblioteca. */
    public const SCHEMES = ['own', 'unesco', 'lcsh', 'bne', 'thema', 'other'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function works(): BelongsToMany
    {
        return $this->belongsToMany(Work::class);
    }

    /** IDs de este término y todos sus términos específicos. */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];
        while ($frontier) {
            $frontier = self::where('library_id', $this->library_id)->whereIn('parent_id', $frontier)->whereNotIn('id', $ids)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }

    /** «Literatura › Novela › Novela histórica». */
    public function path(): string
    {
        $parts = [$this->name];
        $p = $this->parent;
        $guard = 0;
        while ($p && $guard++ < 20) {
            array_unshift($parts, $p->name);
            $p = $p->parent;
        }

        return implode(' › ', $parts);
    }

    /** Dirección del término en el Tesauro de la UNESCO (si es de ese vocabulario). */
    public function uri(): ?string
    {
        return $this->scheme === 'unesco' && $this->code ? \App\Support\UnescoThesaurus::uri($this->code) : null;
    }

    /**
     * Crea (o reutiliza) en la biblioteca la cadena de términos del Tesauro de la UNESCO, con su jerarquía de genéricos.
     *
     * @param  list<array{code: string, label: string}>  $chain  de la raíz al término
     */
    public static function importChain(Library $library, array $chain): ?self
    {
        $parent = null;
        foreach ($chain as $t) {
            $name = mb_substr($t['label'], 0, 200);
            $subject = $library->subjects()->firstOrNew(['scheme' => 'unesco', 'name' => $name]);
            $subject->code = $t['code'];
            if (! $subject->exists || ! $subject->parent_id) {
                $subject->parent_id = $parent?->id;
            }
            $subject->save();
            $parent = $subject;
        }

        return $parent;
    }

    /**
     * Asocia a la obra las materias con esos nombres: reutiliza el término existente (de cualquier vocabulario)
     * y crea los que falten en el vocabulario indicado.
     */
    public static function syncNames(Library $library, Work $work, array $names, string $scheme = 'own'): void
    {
        $ids = collect($names)->map(fn ($name) => ($library->subjects()->where('name', $name)->orderBy('id')->first()
            ?? $library->subjects()->create(['name' => $name, 'scheme' => in_array($scheme, self::SCHEMES, true) ? $scheme : 'own']))->id);
        $work->subjects()->sync($ids->unique()->all());
    }
}
