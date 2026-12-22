<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Branch extends Model
{
    protected $fillable = [
        'code',
        'name',
        'address',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function budgetSetting(): HasOne
    {
        return $this->hasOne(BudgetSetting::class, 'branch_id');
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class, 'branch_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PurchaseTransaction::class, 'branch_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'branch_id');
    }

    public static function defaultBranch(): self
    {
        $first = static::orderBy('id')->first();
        if ($first) {
            return $first;
        }

        return static::create([
            'code' => 'PUSAT',
            'name' => 'Snaprint Pusat',
            'address' => 'Dukuh Zamrud',
            'is_active' => true,
        ]);
    }
}
