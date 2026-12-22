<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionTimeline extends Model
{
    protected $fillable = [
        'purchase_transaction_id',
        'event_time',
        'action',
        'detail',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PurchaseTransaction::class, 'purchase_transaction_id');
    }
}
