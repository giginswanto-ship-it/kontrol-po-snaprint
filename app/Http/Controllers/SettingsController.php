<?php

namespace App\Http\Controllers;

use App\Models\BudgetSetting;
use App\Models\MaterialCategory;
use App\Models\Supplier;
use App\Services\BudgetControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function __construct(private BudgetControlService $budget)
    {
    }

    private function viewScope(Request $request): ?string
    {
        return $request->header('X-Active-Branch') ?: $request->query('branch_id');
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branchId' => ['nullable', 'integer', 'exists:branches,id'],
            'globalLimitMode' => ['nullable', Rule::in(['manual', 'auto_sum'])],
            'globalLimit' => ['required', 'numeric', 'min:0'],
            'overlimitPolicy' => ['required', Rule::in(['block', 'warn'])],
            'warningThresholdPct' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        $scope = $this->viewScope($request);
        $requestedBranch = $data['branchId'] ?? $scope;
        if ($request->user()->isSuperadmin() && ($requestedBranch === 'ALL' || empty($requestedBranch))) {
            return response()->json([
                'message' => 'Pilih cabang spesifik terlebih dahulu untuk mengubah Batasan Limit Total cabang.',
            ], 422);
        }

        $branchId = $this->budget->resolveWriteBranchId($request->user(), $requestedBranch);
        $newCap = (int) round($data['globalLimit']);

        $setting = BudgetSetting::forBranch($branchId);
        $setting->update([
            'global_limit_mode' => 'auto_sum',
            'global_limit' => $newCap,
            'overlimit_policy' => $data['overlimitPolicy'],
            'warning_threshold_pct' => (int) $data['warningThresholdPct'],
        ]);

        $totalSupplierLimit = $this->budget->getTotalSupplierLimit($branchId);
        $message = 'Batasan Limit Total & kebijakan over-limit berhasil disimpan.';
        if ($totalSupplierLimit > $newCap) {
            $message = 'Batasan Limit Total disimpan (' . $this->budget->formatRupiah($newCap, true)
                . '). Total plafon seluruh supplier (' . $this->budget->formatRupiah($totalSupplierLimit, true)
                . ') melebihi batasan ini sehingga limit aktif dashboard dibatasi pada '
                . $this->budget->formatRupiah($newCap, true) . '.';
        }

        return response()->json([
            'message' => $message,
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $scope),
        ]);
    }

    public function storeSupplier(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branchId' => ['nullable', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:160'],
            'pic' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'limit' => ['required', 'numeric', 'min:0'],
            'topDays' => ['required', 'integer', 'min:0'],
        ]);

        $scope = $this->viewScope($request);
        $requestedBranch = $data['branchId'] ?? $scope;
        if ($request->user()->isSuperadmin() && ($requestedBranch === 'ALL' || empty($requestedBranch))) {
            return response()->json([
                'message' => 'Pilih cabang spesifik terlebih dahulu untuk menambahkan supplier.',
            ], 422);
        }

        $branchId = $this->budget->resolveWriteBranchId($request->user(), $requestedBranch);
        $newLimit = (int) round($data['limit']);
        $allocation = $this->budget->validateSupplierLimitAllocation($newLimit, null, $branchId);
        if ($allocation['blocked']) {
            return response()->json([
                'message' => 'Total plafon seluruh supplier (' . $this->budget->formatRupiah($allocation['projectedTotal'], true)
                    . ') melebihi Batasan Limit Total (' . $this->budget->formatRupiah($allocation['cap'], true)
                    . '). Sisa kuota alokasi yang tersedia adalah ' . $this->budget->formatRupiah($allocation['maxAllowedForSupplier'], true) . '.',
                'allocation' => $allocation,
            ], 422);
        }

        Supplier::create([
            'branch_id' => $branchId,
            'name' => trim($data['name']),
            'pic' => trim((string) ($data['pic'] ?? '')) ?: null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'limit_amount' => $newLimit,
            'top_days' => (int) $data['topDays'],
        ]);

        return response()->json([
            'message' => 'Supplier baru berhasil ditambahkan.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $scope),
        ], 201);
    }

    public function updateSupplier(Request $request, Supplier $supplier): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperadmin() && (int) $supplier->branch_id !== (int) $user->branch_id) {
            abort(403, 'Akses ditolak untuk supplier cabang lain.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'pic' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'limit' => ['required', 'numeric', 'min:0'],
            'topDays' => ['required', 'integer', 'min:0'],
        ]);

        $newLimit = (int) round($data['limit']);
        $allocation = $this->budget->validateSupplierLimitAllocation($newLimit, $supplier->id, (int) $supplier->branch_id);
        if ($allocation['blocked']) {
            return response()->json([
                'message' => 'Total plafon seluruh supplier (' . $this->budget->formatRupiah($allocation['projectedTotal'], true)
                    . ') melebihi Batasan Limit Total (' . $this->budget->formatRupiah($allocation['cap'], true)
                    . '). Maksimal plafon untuk supplier ini adalah ' . $this->budget->formatRupiah($allocation['maxAllowedForSupplier'], true) . '.',
                'allocation' => $allocation,
            ], 422);
        }

        $supplier->update([
            'name' => trim($data['name']),
            'pic' => trim((string) ($data['pic'] ?? '')) ?: null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'limit_amount' => $newLimit,
            'top_days' => (int) $data['topDays'],
        ]);

        return response()->json([
            'message' => 'Data supplier berhasil diperbarui.',
            'state' => $this->budget->getBootstrapStateForUser($user, $this->viewScope($request)),
        ]);
    }

    public function destroySupplier(Request $request, Supplier $supplier): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperadmin() && (int) $supplier->branch_id !== (int) $user->branch_id) {
            abort(403, 'Akses ditolak untuk supplier cabang lain.');
        }

        if ($supplier->transactions()->exists()) {
            return response()->json([
                'message' => 'Supplier masih memiliki riwayat transaksi dan tidak dapat dihapus.',
            ], 422);
        }

        $supplier->delete();

        return response()->json([
            'message' => 'Supplier berhasil dihapus.',
            'state' => $this->budget->getBootstrapStateForUser($user, $this->viewScope($request)),
        ]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $name = trim($data['name']);
        MaterialCategory::firstOrCreate(['name' => $name]);

        return response()->json([
            'message' => 'Kategori bahan ditambahkan.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ], 201);
    }

    public function destroyCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string'],
        ]);

        if (MaterialCategory::count() <= 1) {
            return response()->json([
                'message' => 'Minimal harus tersedia 1 kategori bahan.',
            ], 422);
        }

        MaterialCategory::where('name', $data['name'])->delete();

        return response()->json([
            'message' => 'Kategori bahan dihapus.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function syncDefaultCategories(Request $request): JsonResponse
    {
        $added = $this->budget->ensureDefaultCategories();
        $msg = $added > 0
            ? "{$added} kategori standar Snaprint Digital Printing berhasil ditambahkan."
            : 'Seluruh kategori standar Snaprint Digital Printing sudah lengkap.';

        return response()->json([
            'message' => $msg,
            'added' => $added,
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }
}
