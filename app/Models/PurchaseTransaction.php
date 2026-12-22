<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseTransaction extends Model
{
    public const STATUS_BELUM_SJ = 'BELUM_SJ';
    public const STATUS_BELUM_FAKTUR = 'BELUM_FAKTUR';
    public const STATUS_SUDAH_FAKTUR = 'SUDAH_FAKTUR';
    public const STATUS_LUNAS = 'LUNAS';

    protected $fillable = [
        'branch_id',
        'po_number',
        'po_date',
        'supplier_id',
        'category_name',
        'item_desc',
        'qty',
        'unit',
        'amount',
        'paid_amount',
        'status',
        'sj_number',
        'sj_date',
        'invoice_number',
        'invoice_date',
        'due_date',
        'paid_date',
        'payment_method',
        'notes',
        'override_reason',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'qty' => 'float',
        'amount' => 'integer',
        'paid_amount' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TransactionPayment::class, 'purchase_transaction_id')->orderBy('id');
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(TransactionTimeline::class, 'purchase_transaction_id')->orderBy('id');
    }

    public function getOutstandingAmountAttribute(): int
    {
        if ($this->status === self::STATUS_LUNAS) {
            return 0;
        }
        return max(0, (int) $this->amount - (int) $this->paid_amount);
    }
}
