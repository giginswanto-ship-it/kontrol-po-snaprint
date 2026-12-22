<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BudgetSetting;
use App\Models\MaterialCategory;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\TransactionPayment;
use App\Models\TransactionTimeline;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BudgetControlService
{
    public const STATUS_LABELS = [
        PurchaseTransaction::STATUS_BELUM_SJ => 'Belum Ada Surat Jalan',
        PurchaseTransaction::STATUS_BELUM_FAKTUR => 'Belum Ada Faktur',
        PurchaseTransaction::STATUS_SUDAH_FAKTUR => 'Sudah Ada Faktur',
        PurchaseTransaction::STATUS_LUNAS => 'LUNAS',
    ];

    public const DEFAULT_CATEGORIES = [
        'Flexi & Banner',
        'Media Indoor (Albatros, Luster & Kanvas)',
        'Sticker & Vinyl',
        'Kertas & Art Carton',
        'Tinta & Solvent',
        'Laminasi & Finishing',
        'Display & Stand',
        'Akrilik, PVC & Media Rigid (UV)',
        'Tekstil, Sublimasi & DTF',
        'Merchandise & Souvenir',
        'Packaging & Kemasan',
        'Stempel & Perlengkapan Kantor',
        'Sparepart & Consumables Mesin',
        'Lainnya',
    ];

    public function ensureDefaultCategories(): int
    {
        $added = 0;
        foreach (self::DEFAULT_CATEGORIES as $name) {
            $created = MaterialCategory::firstOrCreate(['name' => $name]);
            if ($created->wasRecentlyCreated) {
                $added++;
            }
        }
        return $added;
    }

    public function formatRupiah(int $num, bool $withPrefix = false): string
    {
        $sign = $num < 0 ? '-' : '';
        $formatted = number_format(abs($num), 0, ',', '.');
        return $withPrefix ? "{$sign}Rp {$formatted}" : "{$sign}{$formatted}";
    }

    public function nowTimestamp(): string
    {
        return Carbon::now('Asia/Jakarta')->format('Y-m-d H:i');
    }

    public function resolveBranchId(?int $branchId = null): int
    {
        if ($branchId !== null && Branch::where('id', $branchId)->exists()) {
            return $branchId;
        }
        return Branch::defaultBranch()->id;
    }

    /**
     * Resolves which branch scope a user is viewing ('ALL' or a concrete branch ID).
     * Non-superadmin users are strictly locked to their assigned branch.
     */
    public function resolveViewBranchScope(User $user, ?string $requested = null): int|string
    {
        if (!$user->isSuperadmin()) {
            if (!$user->branch_id) {
                abort(403, 'Akun Anda belum terhubung ke cabang manapun.');
            }
            return (int) $user->branch_id;
        }

        if ($requested === 'ALL') {
            return 'ALL';
        }

        if ($requested !== null && ctype_digit($requested)) {
            $id = (int) $requested;
            if (Branch::where('id', $id)->exists()) {
                return $id;
            }
        }

        $branchCount = Branch::count();
        if ($branchCount > 1) {
            return 'ALL';
        }

        return Branch::defaultBranch()->id;
    }

    /**
     * Resolves a concrete branch ID for write operations (creating PO, supplier, settings).
     */
    public function resolveWriteBranchId(User $user, mixed $requestedBranchId = null): int
    {
        if (!$user->isSuperadmin()) {
            if (!$user->branch_id) {
                abort(403, 'Akun Anda belum terhubung ke cabang manapun.');
            }
            return (int) $user->branch_id;
        }

        if ($requestedBranchId !== null && $requestedBranchId !== '' && $requestedBranchId !== 'ALL') {
            $id = (int) $requestedBranchId;
            if (Branch::where('id', $id)->exists()) {
                return $id;
            }
        }

        return Branch::defaultBranch()->id;
    }

    public function getTotalSupplierLimit(?int $branchId = null): int
    {
        $resolved = $this->resolveBranchId($branchId);
        return (int) Supplier::where('branch_id', $resolved)->sum('limit_amount');
    }

    public function getGlobalLimitCap(?BudgetSetting $setting = null, ?int $branchId = null): int
    {
        $setting = $setting ?: BudgetSetting::current($branchId);
        return max(0, (int) $setting->global_limit);
    }

    /**
     * Effective Global Limit for a branch = Total configured supplier plafonds in that branch,
     * capped at that branch's Batasan Limit Total (global_limit).
     */
    public function getEffectiveGlobalLimit(?BudgetSetting $setting = null, ?int $branchId = null): int
    {
        $resolvedBranchId = $setting?->branch_id ?: $this->resolveBranchId($branchId);
        $setting = $setting ?: BudgetSetting::forBranch($resolvedBranchId);
        $cap = $this->getGlobalLimitCap($setting, $resolvedBranchId);
        $supplierSum = $this->getTotalSupplierLimit($resolvedBranchId);
        return min($supplierSum, $cap);
    }

    /**
     * Validate whether assigning $newLimit to a supplier stays within its branch's Batasan Limit Total.
     * Allows reducing a supplier's limit if existing total already exceeds the cap.
     */
    public function validateSupplierLimitAllocation(int $newLimit, ?int $excludeSupplierId = null, ?int $branchId = null): array
    {
        $newLimit = max(0, $newLimit);
        $currentSupplierLimit = 0;

        if ($excludeSupplierId !== null) {
            $existingSup = Supplier::find($excludeSupplierId);
            if ($existingSup) {
                $branchId = (int) $existingSup->branch_id;
                $currentSupplierLimit = (int) $existingSup->limit_amount;
            }
        }

        $resolvedBranchId = $this->resolveBranchId($branchId);
        $cap = $this->getGlobalLimitCap(null, $resolvedBranchId);

        $otherQuery = Supplier::query()->where('branch_id', $resolvedBranchId);
        if ($excludeSupplierId !== null) {
            $otherQuery->where('id', '!=', $excludeSupplierId);
        }

        $otherSuppliersTotal = (int) $otherQuery->sum('limit_amount');
        $projectedTotal = $otherSuppliersTotal + $newLimit;
        $maxAllowedForSupplier = max(0, $cap - $otherSuppliersTotal);
        $remainingAfter = $cap - $projectedTotal;
        $isOverCap = $projectedTotal > $cap;
        $blocked = $isOverCap && ($excludeSupplierId === null || $newLimit > $currentSupplierLimit);

        return [
            'branchId' => $resolvedBranchId,
            'cap' => $cap,
            'otherSuppliersTotal' => $otherSuppliersTotal,
            'currentSupplierLimit' => $currentSupplierLimit,
            'newLimit' => $newLimit,
            'projectedTotal' => $projectedTotal,
            'maxAllowedForSupplier' => $maxAllowedForSupplier,
            'remainingAfter' => $remainingAfter,
            'isOverCap' => $isOverCap,
            'overBy' => $isOverCap ? ($projectedTotal - $cap) : 0,
            'blocked' => $blocked,
        ];
    }

    /**
     * Authoritative SQL-backed Over-Limit Validation Engine.
     * Evaluates both Branch Global Limit and Supplier Limit directly from SQL.
     */
    public function validateBudgetImpact(int $supplierId, int $newOutstandingAmount, ?int $excludeTxId = null): array
    {
        $supplier = Supplier::find($supplierId);
        $branchId = $this->resolveBranchId($supplier?->branch_id);
        $setting = BudgetSetting::forBranch($branchId);
        $addAmt = max(0, $newOutstandingAmount);

        $baseQuery = PurchaseTransaction::query()
            ->where('branch_id', $branchId)
            ->where('status', '!=', PurchaseTransaction::STATUS_LUNAS);

        if ($excludeTxId !== null) {
            $baseQuery->where('id', '!=', $excludeTxId);
        }

        $globalCurrentUsed = (int) (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(CASE WHEN amount > paid_amount THEN amount - paid_amount ELSE 0 END), 0) as total')
            ->value('total');

        $supplierCurrentUsed = (int) (clone $baseQuery)
            ->where('supplier_id', $supplierId)
            ->selectRaw('COALESCE(SUM(CASE WHEN amount > paid_amount THEN amount - paid_amount ELSE 0 END), 0) as total')
            ->value('total');

        $globalLimitCap = $this->getGlobalLimitCap($setting, $branchId);
        $totalSupplierLimit = $this->getTotalSupplierLimit($branchId);
        $globalLimit = min($totalSupplierLimit, $globalLimitCap);
        $globalCurrentAvail = $globalLimit - $globalCurrentUsed;
        $globalNewUsed = $globalCurrentUsed + $addAmt;
        $globalNewAvail = $globalLimit - $globalNewUsed;
        $globalIsOver = $globalNewAvail < 0;

        $supLimit = $supplier ? (int) $supplier->limit_amount : 0;
        $supCurrentAvail = $supLimit - $supplierCurrentUsed;
        $supNewUsed = $supplierCurrentUsed + $addAmt;
        $supNewAvail = $supLimit - $supNewUsed;
        $supIsOver = $supplier ? ($supNewAvail < 0) : false;

        $isOver = $globalIsOver || $supIsOver;
        $policy = $setting->overlimit_policy ?: 'block';

        return [
            'branchId' => $branchId,
            'global' => [
                'cap' => $globalLimitCap,
                'totalSupplierLimit' => $totalSupplierLimit,
                'limit' => $globalLimit,
                'currentUsed' => $globalCurrentUsed,
                'currentAvailable' => $globalCurrentAvail,
                'newUsed' => $globalNewUsed,
                'newAvailable' => $globalNewAvail,
                'isOver' => $globalIsOver,
                'overBy' => $globalIsOver ? abs($globalNewAvail) : 0,
            ],
            'supplier' => [
                'id' => $supplierId,
                'name' => $supplier ? $supplier->name : '-',
                'limit' => $supLimit,
                'currentUsed' => $supplierCurrentUsed,
                'currentAvailable' => $supCurrentAvail,
                'newUsed' => $supNewUsed,
                'newAvailable' => $supNewAvail,
                'isOver' => $supIsOver,
                'overBy' => $supIsOver ? abs($supNewAvail) : 0,
            ],
            'isOver' => $isOver,
            'policy' => $policy,
            'blocked' => $isOver && $policy === 'block',
        ];
    }

    public function generateNextPoNumber(?int $branchId = null): string
    {
        $resolvedBranchId = $this->resolveBranchId($branchId);
        $branch = Branch::find($resolvedBranchId);
        $code = $branch ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $branch->code)) : 'SNP';
        $year = Carbon::now('Asia/Jakarta')->format('Y');
        $prefix = "PO-{$code}-{$year}-";

        $existing = PurchaseTransaction::where('po_number', 'like', $prefix . '%')->pluck('po_number');

        $maxSeq = 0;
        foreach ($existing as $po) {
            $suffix = substr($po, strlen($prefix));
            if (ctype_digit($suffix)) {
                $num = (int) $suffix;
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Backward-compatible bootstrap state for a single branch.
     */
    public function getBootstrapState(?int $branchId = null): array
    {
        $resolvedBranchId = $this->resolveBranchId($branchId);
        $branch = Branch::findOrFail($resolvedBranchId);
        return $this->buildBranchState($branch, null);
    }

    /**
     * Full multi-branch aware state scoped to the authenticated user & selected branch.
     */
    public function getBootstrapStateForUser(User $user, ?string $requestedBranch = null): array
    {
        $scope = $this->resolveViewBranchScope($user, $requestedBranch);
        if ($scope === 'ALL') {
            return $this->buildConsolidatedState($user);
        }

        $branch = Branch::findOrFail((int) $scope);
        return $this->buildBranchState($branch, $user);
    }

    private function buildBranchState(Branch $branch, ?User $user): array
    {
        $setting = BudgetSetting::forBranch($branch->id);

        $suppliers = Supplier::with('branch')
            ->where('branch_id', $branch->id)
            ->orderBy('id')
            ->get()
            ->map(fn (Supplier $s) => $this->serializeSupplier($s))
            ->values()
            ->all();

        $categories = $this->getAllCategoryNames();

        $transactions = PurchaseTransaction::with(['branch', 'payments', 'timelines'])
            ->where('branch_id', $branch->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (PurchaseTransaction $tx) => $this->serializeTransaction($tx))
            ->values()
            ->all();

        $globalLimitCap = $this->getGlobalLimitCap($setting, $branch->id);
        $totalSupplierLimit = array_reduce($suppliers, fn (int $carry, array $s) => $carry + (int) $s['limit'], 0);
        $effectiveGlobalLimit = min($totalSupplierLimit, $globalLimitCap);

        return [
            'version' => 2,
            'dbDriver' => config('database.default'),
            'auth' => $this->serializeAuthUser($user),
            'activeBranchId' => (string) $branch->id,
            'activeBranch' => $this->serializeBranchBasic($branch),
            'branches' => $this->getBranchesSummaryForUser($user, $branch),
            'users' => ($user && $user->isSuperadmin()) ? $this->getSerializedUsers() : [],
            'settings' => [
                'companyName' => $setting->company_name,
                'globalLimitMode' => 'auto_sum',
                'globalLimit' => $globalLimitCap,
                'totalSupplierLimit' => $totalSupplierLimit,
                'effectiveGlobalLimit' => $effectiveGlobalLimit,
                'remainingAllocation' => $globalLimitCap - $totalSupplierLimit,
                'overlimitPolicy' => $setting->overlimit_policy,
                'warningThresholdPct' => (int) $setting->warning_threshold_pct,
            ],
            'categories' => $categories,
            'suppliers' => $suppliers,
            'transactions' => $transactions,
        ];
    }

    private function buildConsolidatedState(User $user): array
    {
        $branchesSummary = $this->getBranchesSummaryForUser($user, null);

        $suppliers = Supplier::with('branch')
            ->orderBy('branch_id')
            ->orderBy('id')
            ->get()
            ->map(fn (Supplier $s) => $this->serializeSupplier($s))
            ->values()
            ->all();

        $categories = $this->getAllCategoryNames();

        $transactions = PurchaseTransaction::with(['branch', 'payments', 'timelines'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (PurchaseTransaction $tx) => $this->serializeTransaction($tx))
            ->values()
            ->all();

        $totalCap = array_reduce($branchesSummary, fn (int $c, array $b) => $c + (int) $b['globalLimit'], 0);
        $totalSupplierLimit = array_reduce($branchesSummary, fn (int $c, array $b) => $c + (int) $b['totalSupplierLimit'], 0);
        $effectiveGlobalLimit = array_reduce($branchesSummary, fn (int $c, array $b) => $c + (int) $b['effectiveLimit'], 0);

        $firstSetting = BudgetSetting::orderBy('id')->first();

        return [
            'version' => 2,
            'dbDriver' => config('database.default'),
            'auth' => $this->serializeAuthUser($user),
            'activeBranchId' => 'ALL',
            'activeBranch' => null,
            'branches' => $branchesSummary,
            'users' => $this->getSerializedUsers(),
            'settings' => [
                'companyName' => 'SNAPRINT',
                'globalLimitMode' => 'auto_sum',
                'globalLimit' => $totalCap,
                'totalSupplierLimit' => $totalSupplierLimit,
                'effectiveGlobalLimit' => $effectiveGlobalLimit,
                'remainingAllocation' => $totalCap - $totalSupplierLimit,
                'overlimitPolicy' => $firstSetting?->overlimit_policy ?: 'block',
                'warningThresholdPct' => (int) ($firstSetting?->warning_threshold_pct ?: 85),
            ],
            'categories' => $categories,
            'suppliers' => $suppliers,
            'transactions' => $transactions,
        ];
    }

    private function getAllCategoryNames(): array
    {
        $categories = MaterialCategory::orderBy('id')->pluck('name')->values()->all();
        if (empty($categories)) {
            $this->ensureDefaultCategories();
            $categories = MaterialCategory::orderBy('id')->pluck('name')->values()->all();
        }
        return $categories;
    }

    private function serializeAuthUser(?User $user): ?array
    {
        if (!$user) {
            return null;
        }

        $user->loadMissing('branch');

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
            'isSuperadmin' => $user->isSuperadmin(),
            'branchId' => $user->branch_id ? (string) $user->branch_id : null,
            'branchName' => $user->branch?->name,
            'branchCode' => $user->branch?->code,
        ];
    }

    private function serializeBranchBasic(Branch $branch): array
    {
        return [
            'id' => (string) $branch->id,
            'code' => $branch->code,
            'name' => $branch->name,
            'address' => $branch->address ?? '',
            'phone' => $branch->phone ?? '',
            'isActive' => (bool) $branch->is_active,
        ];
    }

    private function getBranchesSummaryForUser(?User $user, ?Branch $fallbackBranch): array
    {
        $query = Branch::with(['budgetSetting', 'users'])->orderBy('id');
        if ($user && !$user->isSuperadmin()) {
            $query->where('id', $user->branch_id);
        } elseif (!$user && $fallbackBranch) {
            $query->where('id', $fallbackBranch->id);
        }

        $branches = $query->get();

        return $branches->map(function (Branch $b) {
            $setting = $b->budgetSetting ?: BudgetSetting::forBranch($b->id);
            $cap = max(0, (int) $setting->global_limit);
            $supplierSum = (int) Supplier::where('branch_id', $b->id)->sum('limit_amount');
            $supplierCount = (int) Supplier::where('branch_id', $b->id)->count();
            $used = (int) PurchaseTransaction::where('branch_id', $b->id)
                ->where('status', '!=', PurchaseTransaction::STATUS_LUNAS)
                ->selectRaw('COALESCE(SUM(CASE WHEN amount > paid_amount THEN amount - paid_amount ELSE 0 END), 0) as total')
                ->value('total');
            $activePoCount = (int) PurchaseTransaction::where('branch_id', $b->id)
                ->where('status', '!=', PurchaseTransaction::STATUS_LUNAS)
                ->count();
            $effectiveLimit = min($supplierSum, $cap);

            return [
                'id' => (string) $b->id,
                'code' => $b->code,
                'name' => $b->name,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'isActive' => (bool) $b->is_active,
                'globalLimit' => $cap,
                'totalSupplierLimit' => $supplierSum,
                'effectiveLimit' => $effectiveLimit,
                'used' => $used,
                'available' => $effectiveLimit - $used,
                'supplierCount' => $supplierCount,
                'activePoCount' => $activePoCount,
                'usernames' => $b->users->pluck('username')->filter()->values()->all(),
            ];
        })->values()->all();
    }

    private function getSerializedUsers(): array
    {
        return User::with('branch')
            ->orderByRaw("CASE WHEN role = 'superadmin' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get()
            ->map(fn (User $u) => [
                'id' => (string) $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'role' => $u->role,
                'branchId' => $u->branch_id ? (string) $u->branch_id : null,
                'branchName' => $u->branch?->name,
                'branchCode' => $u->branch?->code,
                'isActive' => (bool) $u->is_active,
            ])
            ->values()
            ->all();
    }

    public function serializeSupplier(Supplier $s): array
    {
        return [
            'id' => (string) $s->id,
            'branchId' => (string) $s->branch_id,
            'branchName' => $s->branch?->name ?? '',
            'branchCode' => $s->branch?->code ?? '',
            'name' => $s->name,
            'pic' => $s->pic ?? '',
            'phone' => $s->phone ?? '',
            'limit' => (int) $s->limit_amount,
            'topDays' => (int) $s->top_days,
        ];
    }

    public function serializeTransaction(PurchaseTransaction $tx): array
    {
        return [
            'id' => (string) $tx->id,
            'branchId' => (string) $tx->branch_id,
            'branchName' => $tx->branch?->name ?? '',
            'branchCode' => $tx->branch?->code ?? '',
            'poNumber' => $tx->po_number,
            'poDate' => $tx->po_date ? (string) $tx->po_date : '',
            'supplierId' => (string) $tx->supplier_id,
            'category' => $tx->category_name,
            'itemDesc' => $tx->item_desc,
            'qty' => (float) $tx->qty,
            'unit' => $tx->unit,
            'amount' => (int) $tx->amount,
            'paidAmount' => (int) $tx->paid_amount,
            'status' => $tx->status,
            'sjNumber' => $tx->sj_number ?? '',
            'sjDate' => $tx->sj_date ? (string) $tx->sj_date : '',
            'invoiceNumber' => $tx->invoice_number ?? '',
            'invoiceDate' => $tx->invoice_date ? (string) $tx->invoice_date : '',
            'dueDate' => $tx->due_date ? (string) $tx->due_date : '',
            'paidDate' => $tx->paid_date ? (string) $tx->paid_date : '',
            'paymentMethod' => $tx->payment_method ?? '',
            'notes' => $tx->notes ?? '',
            'overrideReason' => $tx->override_reason ?? '',
            'payments' => $tx->payments->map(fn (TransactionPayment $p) => [
                'date' => (string) $p->payment_date,
                'amount' => (int) $p->amount,
                'method' => $p->method,
                'note' => $p->note ?? '',
            ])->values()->all(),
            'timeline' => $tx->timelines->map(fn (TransactionTimeline $t) => [
                'timestamp' => $t->event_time,
                'action' => $t->action,
                'detail' => $t->detail,
            ])->values()->all(),
        ];
    }

    public function clearForProduction(?int $branchId = null): void
    {
        $resolvedBranchId = $this->resolveBranchId($branchId);

        DB::transaction(function () use ($resolvedBranchId) {
            $txIds = PurchaseTransaction::where('branch_id', $resolvedBranchId)->pluck('id');
            if ($txIds->isNotEmpty()) {
                TransactionPayment::whereIn('purchase_transaction_id', $txIds)->delete();
                TransactionTimeline::whereIn('purchase_transaction_id', $txIds)->delete();
            }
            PurchaseTransaction::where('branch_id', $resolvedBranchId)->delete();
            Supplier::where('branch_id', $resolvedBranchId)->delete();

            $setting = BudgetSetting::forBranch($resolvedBranchId);
            $setting->update([
                'company_name' => 'SNAPRINT',
                'global_limit_mode' => 'auto_sum',
                'global_limit' => 50000000,
                'overlimit_policy' => 'block',
                'warning_threshold_pct' => 85,
            ]);

            $this->ensureDefaultCategories();

            Supplier::create([
                'branch_id' => $resolvedBranchId,
                'name' => 'Supplier Umum Bahan Cetak',
                'pic' => '-',
                'phone' => '-',
                'limit_amount' => 50000000,
                'top_days' => 30,
            ]);
        });
    }

    public function importJsonBackup(array $payload, ?int $branchId = null): void
    {
        $resolvedBranchId = $this->resolveBranchId($branchId);

        DB::transaction(function () use ($payload, $resolvedBranchId) {
            $txIds = PurchaseTransaction::where('branch_id', $resolvedBranchId)->pluck('id');
            if ($txIds->isNotEmpty()) {
                TransactionPayment::whereIn('purchase_transaction_id', $txIds)->delete();
                TransactionTimeline::whereIn('purchase_transaction_id', $txIds)->delete();
            }
            PurchaseTransaction::where('branch_id', $resolvedBranchId)->delete();
            Supplier::where('branch_id', $resolvedBranchId)->delete();

            $settings = $payload['settings'] ?? [];
            $setting = BudgetSetting::forBranch($resolvedBranchId);
            $setting->update([
                'company_name' => $settings['companyName'] ?? 'SNAPRINT',
                'global_limit_mode' => 'auto_sum',
                'global_limit' => max(0, (int) ($settings['globalLimit'] ?? 50000000)),
                'overlimit_policy' => in_array($settings['overlimitPolicy'] ?? 'block', ['block', 'warn'], true)
                    ? $settings['overlimitPolicy']
                    : 'block',
                'warning_threshold_pct' => max(50, min(100, (int) ($settings['warningThresholdPct'] ?? 85))),
            ]);

            foreach ($payload['categories'] ?? self::DEFAULT_CATEGORIES as $catName) {
                $clean = trim((string) $catName);
                if ($clean !== '') {
                    MaterialCategory::firstOrCreate(['name' => $clean]);
                }
            }

            $supplierIdMap = [];
            foreach ($payload['suppliers'] ?? [] as $s) {
                $created = Supplier::create([
                    'branch_id' => $resolvedBranchId,
                    'name' => trim((string) ($s['name'] ?? 'Supplier')),
                    'pic' => trim((string) ($s['pic'] ?? '')),
                    'phone' => trim((string) ($s['phone'] ?? '')),
                    'limit_amount' => max(0, (int) ($s['limit'] ?? 0)),
                    'top_days' => max(0, (int) ($s['topDays'] ?? 30)),
                ]);
                $supplierIdMap[(string) ($s['id'] ?? $created->id)] = $created->id;
            }

            $fallbackSupplierId = Supplier::where('branch_id', $resolvedBranchId)->value('id');
            if (!$fallbackSupplierId) {
                $fallbackSupplierId = Supplier::create([
                    'branch_id' => $resolvedBranchId,
                    'name' => 'Supplier Umum',
                    'limit_amount' => (int) $setting->global_limit,
                    'top_days' => 30,
                ])->id;
            }

            foreach (array_reverse($payload['transactions'] ?? []) as $txData) {
                $mappedSupId = $supplierIdMap[(string) ($txData['supplierId'] ?? '')] ?? $fallbackSupplierId;
                $poNumber = trim((string) ($txData['poNumber'] ?? ''));
                if ($poNumber === '' || PurchaseTransaction::where('po_number', $poNumber)->exists()) {
                    $poNumber = $this->generateNextPoNumber($resolvedBranchId);
                }

                $tx = PurchaseTransaction::create([
                    'branch_id' => $resolvedBranchId,
                    'po_number' => $poNumber,
                    'po_date' => !empty($txData['poDate']) ? $txData['poDate'] : Carbon::now('Asia/Jakarta')->toDateString(),
                    'supplier_id' => $mappedSupId,
                    'category_name' => trim((string) ($txData['category'] ?? 'Lainnya')),
                    'item_desc' => trim((string) ($txData['itemDesc'] ?? '-')),
                    'qty' => (float) ($txData['qty'] ?? 1),
                    'unit' => trim((string) ($txData['unit'] ?? 'Pcs')),
                    'amount' => max(0, (int) ($txData['amount'] ?? 0)),
                    'paid_amount' => max(0, (int) ($txData['paidAmount'] ?? 0)),
                    'status' => $txData['status'] ?? PurchaseTransaction::STATUS_BELUM_SJ,
                    'sj_number' => ($txData['sjNumber'] ?? '') ?: null,
                    'sj_date' => ($txData['sjDate'] ?? '') ?: null,
                    'invoice_number' => ($txData['invoiceNumber'] ?? '') ?: null,
                    'invoice_date' => ($txData['invoiceDate'] ?? '') ?: null,
                    'due_date' => ($txData['dueDate'] ?? '') ?: null,
                    'paid_date' => ($txData['paidDate'] ?? '') ?: null,
                    'payment_method' => ($txData['paymentMethod'] ?? '') ?: null,
                    'notes' => ($txData['notes'] ?? '') ?: null,
                    'override_reason' => ($txData['overrideReason'] ?? '') ?: null,
                ]);

                foreach ($txData['payments'] ?? [] as $p) {
                    $tx->payments()->create([
                        'payment_date' => !empty($p['date']) ? $p['date'] : Carbon::now('Asia/Jakarta')->toDateString(),
                        'amount' => max(0, (int) ($p['amount'] ?? 0)),
                        'method' => $p['method'] ?? 'Transfer Bank',
                        'note' => ($p['note'] ?? '') ?: null,
                    ]);
                }

                foreach ($txData['timeline'] ?? [] as $tl) {
                    $tx->timelines()->create([
                        'event_time' => $tl['timestamp'] ?? $this->nowTimestamp(),
                        'action' => $tl['action'] ?? 'Log',
                        'detail' => $tl['detail'] ?? '-',
                    ]);
                }
            }
        });
    }
}
