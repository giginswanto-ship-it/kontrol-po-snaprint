<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetSetting extends Model
{
    protected $fillable = [
        'branch_id',
        'company_name',
        'global_limit_mode',
        'global_limit',
        'overlimit_policy',
        'warning_threshold_pct',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'global_limit' => 'integer',
        'warning_threshold_pct' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public static function forBranch(int $branchId): self
    {
        return static::firstOrCreate(
            ['branch_id' => $branchId],
            [
                'company_name' => 'SNAPRINT',
                'global_limit_mode' => 'auto_sum',
                'global_limit' => 50000000,
                'overlimit_policy' => 'block',
                'warning_threshold_pct' => 85,
            ]
        );
    }

    public static function current(?int $branchId = null): self
    {
        $resolvedBranchId = $branchId ?: Branch::defaultBranch()->id;
        return static::forBranch($resolvedBranchId);
    }
}
