<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['location_id', 'condition', 'availability', 'acquired_on', 'acquired_from', 'price', 'currency', 'acquisition_method', 'current_value', 'signature', 'inventory_number', 'barcode', 'inscription', 'notes'])]
class Copy extends Model
{
    use SoftDeletes;

    public const CONDITIONS = ['new', 'good', 'fair', 'poor'];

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
}
