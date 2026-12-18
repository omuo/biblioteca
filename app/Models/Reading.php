<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['status', 'started_on', 'finished_on', 'rating', 'notes'])]
class Reading extends Model
{
    public const STATUSES = ['want', 'reading', 'read', 'abandoned'];

    protected function casts(): array
    {
        return ['started_on' => 'date', 'finished_on' => 'date', 'rating' => 'integer'];
    }

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class)->withTrashed();
    }
}
