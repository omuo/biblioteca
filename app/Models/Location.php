<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'parent_id'])]
class Location extends Model
{
    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function copies(): HasMany
    {
        return $this->hasMany(Copy::class);
    }

    /** Ruta completa: "Casa › Salón › Estantería 2". */
    public static function paths(int $libraryId): array
    {
        $all = self::where('library_id', $libraryId)->get(['id', 'parent_id', 'name'])->keyBy('id');
        $paths = [];
        foreach ($all as $loc) {
            $parts = [$loc->name];
            $p = $loc->parent_id;
            $guard = 0;
            while ($p && isset($all[$p]) && $guard++ < 20) {
                array_unshift($parts, $all[$p]->name);
                $p = $all[$p]->parent_id;
            }
            $paths[$loc->id] = implode(' › ', $parts);
        }
        asort($paths, SORT_NATURAL | SORT_FLAG_CASE);

        return $paths;
    }

    /** IDs de esta ubicación y todas sus descendientes. */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];
        while ($frontier) {
            $frontier = self::where('library_id', $this->library_id)->whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }
}
