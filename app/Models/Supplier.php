<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'branch_id',
        'name',
        'pic',
        'phone',
        'limit_amount',
        'top_days',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'limit_amount' => 'integer',
        'top_days' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PurchaseTransaction::class, 'supplier_id');
    }
}
