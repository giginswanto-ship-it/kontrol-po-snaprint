<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Services\BudgetControlService;
use Carbon\Carbon;
use Database\Seeders\SnaprintDemoSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(private BudgetControlService $budget)
    {
    }

    private function requestedViewScope(Request $request): ?string
    {
        return $request->query('branch_id') ?: $request->header('X-Active-Branch');
    }

    public function index(Request $request)
    {
        $initialState = $this->budget->getBootstrapStateForUser(
            $request->user(),
            $this->requestedViewScope($request)
        );

        return view('dashboard', [
            'initialState' => $initialState,
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        return response()->json(
            $this->budget->getBootstrapStateForUser(
                $request->user(),
                $this->requestedViewScope($request)
            )
        );
    }

    public function validateBudget(Request $request): JsonResponse
    {
        $data = $request->validate([
            'supplierId' => ['required', 'integer', 'exists:suppliers,id'],
            'newOutstandingAmount' => ['required', 'numeric', 'min:0'],
            'excludeTxId' => ['nullable', 'integer'],
        ]);

        $supplier = Supplier::findOrFail((int) $data['supplierId']);
        $user = $request->user();
        if (!$user->isSuperadmin() && (int) $supplier->branch_id !== (int) $user->branch_id) {
            abort(403, 'Akses ditolak untuk supplier cabang lain.');
        }

        $result = $this->budget->validateBudgetImpact(
            (int) $data['supplierId'],
            (int) round($data['newOutstandingAmount']),
            !empty($data['excludeTxId']) ? (int) $data['excludeTxId'] : null
        );

        return response()->json($result);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $scope = $this->budget->resolveViewBranchScope($request->user(), $this->requestedViewScope($request));
        $branchSuffix = 'ALL';
        if ($scope !== 'ALL') {
            $branch = Branch::find((int) $scope);
            $branchSuffix = $branch ? preg_replace('/[^A-Za-z0-9_-]/', '', $branch->code) : 'CABANG';
        }

        $filename = "Snaprint_Kontrol_Budget_{$branchSuffix}_" . Carbon::now('Asia/Jakarta')->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($scope) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Cabang',
                'No PO',
                'Tanggal PO',
                'Supplier',
                'Kategori Bahan',
                'Item / Deskripsi',
                'Qty',
                'Satuan',
                'Nilai PO (Rp)',
                'Sudah Dibayar (Rp)',
                'Sisa Outstanding (Rp)',
                'Status',
                'No Surat Jalan',
                'Tgl Surat Jalan',
                'No Faktur',
                'Tgl Faktur',
                'Jatuh Tempo',
                'Tgl Lunas',
                'Metode Bayar',
                'Catatan',
            ]);

            $query = PurchaseTransaction::with(['supplier', 'branch'])->orderByDesc('id');
            if ($scope !== 'ALL') {
                $query->where('branch_id', (int) $scope);
            }

            foreach ($query->get() as $tx) {
                fputcsv($out, [
                    $tx->branch ? $tx->branch->name : '-',
                    $tx->po_number,
                    $tx->po_date,
                    $tx->supplier ? $tx->supplier->name : '-',
                    $tx->category_name,
                    $tx->item_desc,
                    $tx->qty,
                    $tx->unit,
                    $tx->amount,
                    $tx->paid_amount,
                    $tx->outstanding_amount,
                    BudgetControlService::STATUS_LABELS[$tx->status] ?? $tx->status,
                    $tx->sj_number ?? '',
                    $tx->sj_date ?? '',
                    $tx->invoice_number ?? '',
                    $tx->invoice_date ?? '',
                    $tx->due_date ?? '',
                    $tx->paid_date ?? '',
                    $tx->payment_method ?? '',
                    $tx->notes ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportJson(Request $request)
    {
        $state = $this->budget->getBootstrapStateForUser($request->user(), $this->requestedViewScope($request));
        $branchSuffix = $state['activeBranch'] ? preg_replace('/[^A-Za-z0-9_-]/', '', $state['activeBranch']['code']) : 'ALL';
        $filename = "Snaprint_Backup_{$branchSuffix}_" . Carbon::now('Asia/Jakarta')->format('Y-m-d') . '.json';
        $payload = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return response($payload, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function importJson(Request $request): JsonResponse
    {
        $payload = $request->all();
        if (!isset($payload['settings']) || !isset($payload['suppliers']) || !isset($payload['transactions'])) {
            return response()->json(['message' => 'Format file backup JSON tidak valid.'], 422);
        }

        $scope = $this->requestedViewScope($request);
        if ($request->user()->isSuperadmin() && $scope === 'ALL') {
            return response()->json(['message' => 'Pilih cabang spesifik terlebih dahulu sebelum melakukan restore backup.'], 422);
        }

        $branchId = $this->budget->resolveWriteBranchId($request->user(), $scope);
        $this->budget->importJsonBackup($payload, $branchId);

        return response()->json([
            'message' => 'Data cabang berhasil di-restore dari file backup.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $scope),
        ]);
    }

    public function resetDemo(Request $request): JsonResponse
    {
        $scope = $this->requestedViewScope($request);
        if ($request->user()->isSuperadmin() && $scope === 'ALL') {
            return response()->json(['message' => 'Pilih cabang spesifik terlebih dahulu untuk memuat ulang data demo cabang tersebut.'], 422);
        }

        $branchId = $this->budget->resolveWriteBranchId($request->user(), $scope);
        (new SnaprintDemoSeeder())->seedForBranch($branchId);

        return response()->json([
            'message' => 'Data demo Snaprint berhasil dimuat ulang untuk cabang aktif.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $scope),
        ]);
    }

    public function clearProduction(Request $request): JsonResponse
    {
        $scope = $this->requestedViewScope($request);
        if ($request->user()->isSuperadmin() && $scope === 'ALL') {
            return response()->json(['message' => 'Pilih cabang spesifik terlebih dahulu untuk mengosongkan data cabang tersebut.'], 422);
        }

        $branchId = $this->budget->resolveWriteBranchId($request->user(), $scope);
        $this->budget->clearForProduction($branchId);

        return response()->json([
            'message' => 'Data cabang berhasil dikosongkan dan siap digunakan untuk operasional.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $scope),
        ]);
    }
}
