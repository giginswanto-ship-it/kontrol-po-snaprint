<?php

namespace App\Http\Controllers;

use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Services\BudgetControlService;
use App\Services\PaymentInvoicePdfService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function __construct(private BudgetControlService $budget)
    {
    }

    private function viewScope(Request $request): ?string
    {
        return $request->header('X-Active-Branch') ?: $request->query('branch_id');
    }

    private function authorizeTransactionAccess(Request $request, PurchaseTransaction $transaction): void
    {
        $user = $request->user();
        if (!$user->isSuperadmin() && (int) $transaction->branch_id !== (int) $user->branch_id) {
            abort(403, 'Akses ditolak untuk transaksi cabang lain.');
        }
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'poNumber' => ['nullable', 'string', 'max:80', 'unique:purchase_transactions,po_number'],
            'poDate' => ['required', 'date'],
            'supplierId' => ['required', 'integer', 'exists:suppliers,id'],
            'category' => ['required', 'string', 'max:120'],
            'itemDesc' => ['required', 'string', 'max:255'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'min:1'],
            'status' => ['required', Rule::in([
                PurchaseTransaction::STATUS_BELUM_SJ,
                PurchaseTransaction::STATUS_BELUM_FAKTUR,
                PurchaseTransaction::STATUS_SUDAH_FAKTUR,
            ])],
            'sjNumber' => ['nullable', 'string', 'max:80'],
            'sjDate' => ['nullable', 'date'],
            'invoiceNumber' => ['nullable', 'string', 'max:80'],
            'invoiceDate' => ['nullable', 'date'],
            'dueDate' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'overrideReason' => ['nullable', 'string'],
        ]);

        $supplier = Supplier::findOrFail((int) $data['supplierId']);
        $user = $request->user();
        if (!$user->isSuperadmin() && (int) $supplier->branch_id !== (int) $user->branch_id) {
            abort(403, 'Supplier yang dipilih bukan milik cabang Anda.');
        }

        $branchId = (int) $supplier->branch_id;
        $amount = (int) round($data['amount']);
        $supplierId = (int) $supplier->id;
        $overrideReason = trim((string) ($data['overrideReason'] ?? ''));

        $check = $this->budget->validateBudgetImpact($supplierId, $amount, null);
        if ($check['blocked']) {
            return response()->json([
                'message' => 'PO diblokir otomatis oleh sistem karena melebihi batas plafon Available.',
                'validation' => $check,
            ], 422);
        }

        if ($check['isOver'] && $overrideReason === '') {
            return response()->json([
                'message' => 'Transaksi melebihi plafon. Alasan otorisasi wajib diisi.',
                'validation' => $check,
            ], 422);
        }

        $tx = DB::transaction(function () use ($data, $branchId, $amount, $supplierId, $supplier, $overrideReason) {
            $poNumber = trim((string) ($data['poNumber'] ?? '')) ?: $this->budget->generateNextPoNumber($branchId);
            $status = $data['status'];

            $sjNumber = null;
            $sjDate = null;
            $invNumber = null;
            $invDate = null;
            $dueDate = null;

            if ($status === PurchaseTransaction::STATUS_BELUM_FAKTUR) {
                $sjNumber = trim((string) ($data['sjNumber'] ?? '')) ?: null;
                $sjDate = $data['sjDate'] ?? $data['poDate'];
            } elseif ($status === PurchaseTransaction::STATUS_SUDAH_FAKTUR) {
                $invNumber = trim((string) ($data['invoiceNumber'] ?? '')) ?: null;
                $invDate = $data['invoiceDate'] ?? $data['poDate'];
                $dueDate = $data['dueDate'] ?? Carbon::parse($invDate)->addDays($supplier->top_days ?? 30)->toDateString();
            }

            $tx = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => $poNumber,
                'po_date' => $data['poDate'],
                'supplier_id' => $supplierId,
                'category_name' => $data['category'],
                'item_desc' => trim($data['itemDesc']),
                'qty' => (float) $data['qty'],
                'unit' => trim($data['unit']),
                'amount' => $amount,
                'paid_amount' => 0,
                'status' => $status,
                'sj_number' => $sjNumber,
                'sj_date' => $sjDate,
                'invoice_number' => $invNumber,
                'invoice_date' => $invDate,
                'due_date' => $dueDate,
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                'override_reason' => $overrideReason ?: null,
            ]);

            $statusLabel = BudgetControlService::STATUS_LABELS[$status] ?? $status;
            $detail = "Status awal: {$statusLabel} • Nilai: " . $this->budget->formatRupiah($amount, true);
            if ($overrideReason !== '') {
                $detail .= " • Otorisasi Over-Limit: {$overrideReason}";
            }

            $tx->timelines()->create([
                'event_time' => $this->budget->nowTimestamp(),
                'action' => 'PO Dibuat',
                'detail' => $detail,
            ]);

            return $tx;
        });

        return response()->json([
            'message' => "PO {$tx->po_number} berhasil disimpan ke SQL & langsung memotong plafon Available.",
            'state' => $this->budget->getBootstrapStateForUser($user, $this->viewScope($request)),
        ], 201);
    }

    public function update(Request $request, PurchaseTransaction $transaction): JsonResponse
    {
        $this->authorizeTransactionAccess($request, $transaction);

        $data = $request->validate([
            'poNumber' => ['required', 'string', 'max:80', Rule::unique('purchase_transactions', 'po_number')->ignore($transaction->id)],
            'poDate' => ['required', 'date'],
            'supplierId' => ['required', 'integer', 'exists:suppliers,id'],
            'category' => ['required', 'string', 'max:120'],
            'itemDesc' => ['required', 'string', 'max:255'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'min:1'],
            'status' => ['required', Rule::in([
                PurchaseTransaction::STATUS_BELUM_SJ,
                PurchaseTransaction::STATUS_BELUM_FAKTUR,
                PurchaseTransaction::STATUS_SUDAH_FAKTUR,
            ])],
            'sjNumber' => ['nullable', 'string', 'max:80'],
            'invoiceNumber' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
            'overrideReason' => ['nullable', 'string'],
        ]);

        $supplier = Supplier::findOrFail((int) $data['supplierId']);
        if (!$request->user()->isSuperadmin() && (int) $supplier->branch_id !== (int) $request->user()->branch_id) {
            abort(403, 'Supplier yang dipilih bukan milik cabang Anda.');
        }

        $amount = (int) round($data['amount']);
        $supplierId = (int) $supplier->id;
        $overrideReason = trim((string) ($data['overrideReason'] ?? ''));
        $newOutstanding = max(0, $amount - (int) $transaction->paid_amount);

        $check = $this->budget->validateBudgetImpact($supplierId, $newOutstanding, $transaction->id);
        if ($check['blocked']) {
            return response()->json([
                'message' => 'Perubahan PO diblokir otomatis karena melebihi batas plafon Available.',
                'validation' => $check,
            ], 422);
        }

        if ($check['isOver'] && $overrideReason === '') {
            return response()->json([
                'message' => 'Perubahan melebihi plafon. Alasan otorisasi wajib diisi.',
                'validation' => $check,
            ], 422);
        }

        DB::transaction(function () use ($transaction, $data, $amount, $supplier, $supplierId, $overrideReason) {
            $updateFields = [
                'branch_id' => (int) $supplier->branch_id,
                'po_number' => trim($data['poNumber']),
                'po_date' => $data['poDate'],
                'supplier_id' => $supplierId,
                'category_name' => $data['category'],
                'item_desc' => trim($data['itemDesc']),
                'qty' => (float) $data['qty'],
                'unit' => trim($data['unit']),
                'amount' => $amount,
                'status' => $data['status'],
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                'override_reason' => $overrideReason ?: $transaction->override_reason,
            ];

            if ($data['status'] === PurchaseTransaction::STATUS_BELUM_FAKTUR && !empty($data['sjNumber'])) {
                $updateFields['sj_number'] = trim($data['sjNumber']);
            }
            if ($data['status'] === PurchaseTransaction::STATUS_SUDAH_FAKTUR && !empty($data['invoiceNumber'])) {
                $updateFields['invoice_number'] = trim($data['invoiceNumber']);
            }

            $transaction->update($updateFields);

            $transaction->timelines()->create([
                'event_time' => $this->budget->nowTimestamp(),
                'action' => 'Transaksi Diubah',
                'detail' => "Data PO {$transaction->po_number} diperbarui (Nominal: " . $this->budget->formatRupiah($amount, true) . ')',
            ]);
        });

        return response()->json([
            'message' => "Transaksi {$transaction->po_number} berhasil diperbarui.",
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function destroy(Request $request, PurchaseTransaction $transaction): JsonResponse
    {
        $this->authorizeTransactionAccess($request, $transaction);

        $poNumber = $transaction->po_number;
        $transaction->delete();

        return response()->json([
            'message' => "Transaksi {$poNumber} berhasil dihapus dari database.",
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function receiveSuratJalan(Request $request, PurchaseTransaction $transaction): JsonResponse
    {
        $this->authorizeTransactionAccess($request, $transaction);

        $data = $request->validate([
            'sjNumber' => ['required', 'string', 'max:80'],
            'sjDate' => ['required', 'date'],
            'adjustedAmount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $finalAmt = (int) round($data['adjustedAmount']);
        $newOutstanding = max(0, $finalAmt - (int) $transaction->paid_amount);
        $check = $this->budget->validateBudgetImpact($transaction->supplier_id, $newOutstanding, $transaction->id);

        if ($check['blocked']) {
            return response()->json([
                'message' => 'Penyesuaian nominal diblokir karena melebihi batas plafon Available.',
                'validation' => $check,
            ], 422);
        }

        DB::transaction(function () use ($transaction, $data, $finalAmt) {
            $transaction->update([
                'status' => PurchaseTransaction::STATUS_BELUM_FAKTUR,
                'sj_number' => trim($data['sjNumber']),
                'sj_date' => $data['sjDate'],
                'amount' => $finalAmt,
            ]);

            $note = trim((string) ($data['note'] ?? ''));
            $detail = "No. SJ: {$transaction->sj_number} ({$transaction->sj_date}) • Nilai: " . $this->budget->formatRupiah($finalAmt, true);
            if ($note !== '') {
                $detail .= " • {$note}";
            }

            $transaction->timelines()->create([
                'event_time' => $this->budget->nowTimestamp(),
                'action' => 'Surat Jalan Diterima',
                'detail' => $detail,
            ]);
        });

        return response()->json([
            'message' => 'Surat Jalan dicatat. Status berpindah ke Belum Ada Faktur.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function inputFaktur(Request $request, PurchaseTransaction $transaction): JsonResponse
    {
        $this->authorizeTransactionAccess($request, $transaction);

        $data = $request->validate([
            'invoiceNumber' => ['required', 'string', 'max:80'],
            'invoiceDate' => ['required', 'date'],
            'dueDate' => ['required', 'date'],
            'adjustedAmount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $finalAmt = (int) round($data['adjustedAmount']);
        $newOutstanding = max(0, $finalAmt - (int) $transaction->paid_amount);
        $check = $this->budget->validateBudgetImpact($transaction->supplier_id, $newOutstanding, $transaction->id);

        if ($check['blocked']) {
            return response()->json([
                'message' => 'Nilai faktur diblokir karena melebihi batas plafon Available.',
                'validation' => $check,
            ], 422);
        }

        DB::transaction(function () use ($transaction, $data, $finalAmt) {
            $transaction->update([
                'status' => PurchaseTransaction::STATUS_SUDAH_FAKTUR,
                'invoice_number' => trim($data['invoiceNumber']),
                'invoice_date' => $data['invoiceDate'],
                'due_date' => $data['dueDate'],
                'amount' => $finalAmt,
            ]);

            $note = trim((string) ($data['note'] ?? ''));
            $detail = "No. Faktur: {$transaction->invoice_number} • Jatuh Tempo: {$transaction->due_date} • Nilai: " . $this->budget->formatRupiah($finalAmt, true);
            if ($note !== '') {
                $detail .= " • {$note}";
            }

            $transaction->timelines()->create([
                'event_time' => $this->budget->nowTimestamp(),
                'action' => 'Faktur Diinput',
                'detail' => $detail,
            ]);
        });

        return response()->json([
            'message' => 'Faktur berhasil diinput. Status berpindah ke Sudah Ada Faktur.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function recordPayment(Request $request, PurchaseTransaction $transaction): JsonResponse
    {
        $this->authorizeTransactionAccess($request, $transaction);

        $data = $request->validate([
            'payAmount' => ['required', 'numeric', 'min:1'],
            'payDate' => ['required', 'date'],
            'method' => ['required', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $outstanding = $transaction->outstanding_amount;
        if ($outstanding <= 0) {
            return response()->json(['message' => 'Transaksi ini sudah lunas.'], 422);
        }

        $payNow = min($outstanding, (int) round($data['payAmount']));
        $note = trim((string) ($data['note'] ?? ''));

        $isFullyPaid = false;

        DB::transaction(function () use ($transaction, $data, $payNow, $note, &$isFullyPaid) {
            $transaction->payments()->create([
                'payment_date' => $data['payDate'],
                'amount' => $payNow,
                'method' => $data['method'],
                'note' => $note ?: null,
            ]);

            $newPaid = (int) $transaction->paid_amount + $payNow;
            $remaining = max(0, (int) $transaction->amount - $newPaid);

            if ($remaining === 0) {
                $isFullyPaid = true;
                $transaction->update([
                    'paid_amount' => $newPaid,
                    'status' => PurchaseTransaction::STATUS_LUNAS,
                    'paid_date' => $data['payDate'],
                    'payment_method' => $data['method'],
                ]);

                $detail = 'Dibayar ' . $this->budget->formatRupiah($payNow, true) . " via {$data['method']}. Plafon Available bertambah kembali.";
                if ($note !== '') {
                    $detail .= " • {$note}";
                }
                $transaction->timelines()->create([
                    'event_time' => $this->budget->nowTimestamp(),
                    'action' => 'Pelunasan Penuh (LUNAS)',
                    'detail' => $detail,
                ]);
            } else {
                $transaction->update([
                    'paid_amount' => $newPaid,
                ]);

                $detail = 'Dibayar ' . $this->budget->formatRupiah($payNow, true) . " via {$data['method']}. Sisa tagihan: " . $this->budget->formatRupiah($remaining, true) . '.';
                if ($note !== '') {
                    $detail .= " • {$note}";
                }
                $transaction->timelines()->create([
                    'event_time' => $this->budget->nowTimestamp(),
                    'action' => 'Pembayaran Parsial',
                    'detail' => $detail,
                ]);
            }
        });

        $msg = $isFullyPaid
            ? 'Faktur LUNAS! Plafon Available bertambah kembali sebesar ' . $this->budget->formatRupiah($payNow, true) . '.'
            : 'Pembayaran parsial ' . $this->budget->formatRupiah($payNow, true) . ' tercatat. Plafon Available bertambah kembali.';

        return response()->json([
            'message' => $msg,
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function revertPaid(Request $request, PurchaseTransaction $transaction): JsonResponse
    {
        $this->authorizeTransactionAccess($request, $transaction);

        if ($transaction->status !== PurchaseTransaction::STATUS_LUNAS) {
            return response()->json(['message' => 'Transaksi bukan berstatus Lunas.'], 422);
        }

        DB::transaction(function () use ($transaction) {
            $transaction->payments()->delete();
            $transaction->update([
                'status' => PurchaseTransaction::STATUS_SUDAH_FAKTUR,
                'paid_amount' => 0,
                'paid_date' => null,
                'payment_method' => null,
            ]);

            $transaction->timelines()->create([
                'event_time' => $this->budget->nowTimestamp(),
                'action' => 'Status Lunas Dibatalkan',
                'detail' => 'Transaksi dikembalikan ke status Sudah Ada Faktur (Outstanding).',
            ]);
        });

        return response()->json([
            'message' => 'Status lunas dibatalkan. Transaksi kembali memotong limit Used.',
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function paymentInvoiceView(
        Request $request,
        PurchaseTransaction $transaction,
        PaymentInvoicePdfService $pdfService
    ) {
        $this->authorizeTransactionAccess($request, $transaction);
        $doc = $pdfService->buildDocumentData($transaction);

        return view('documents.faktur-pembayaran', [
            'doc' => $doc,
        ]);
    }

    public function downloadPaymentInvoicePdf(
        Request $request,
        PurchaseTransaction $transaction,
        PaymentInvoicePdfService $pdfService
    ) {
        $this->authorizeTransactionAccess($request, $transaction);
        $doc = $pdfService->buildDocumentData($transaction);
        $pdfBytes = $pdfService->generatePdf($transaction);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $doc['filename'] . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
