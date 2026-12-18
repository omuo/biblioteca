<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['borrower_user_id', 'borrower_name', 'lent_on', 'due_on', 'notes'])]
class Loan extends Model
{
    protected function casts(): array
    {
        return ['lent_on' => 'date', 'due_on' => 'date', 'returned_on' => 'date'];
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(Copy::class)->withTrashed();
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_user_id')->withTrashed();
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('returned_on');
    }

    public function isOpen(): bool
    {
        return $this->returned_on === null;
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->due_on !== null && $this->due_on->lt(today());
    }

    public function borrowerLabel(): string
    {
        return $this->borrower?->name ?? ($this->borrower_name ?: '—');
    }
}
