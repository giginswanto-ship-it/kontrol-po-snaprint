<?php

namespace Tests\Feature;

use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use Database\Seeders\SnaprintDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SnaprintDemoSeeder::class);
    }

    public function test_dashboard_renders_with_sql_initial_state(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Kontrol Budget Pembelian Bahan');
        $response->assertSee('window.__SNAPRINT_INITIAL_STATE__', false);
        $response->assertSee('PO-SNP-2026-001');
    }

    public function test_overlimit_po_is_blocked_by_sql_engine_in_strict_mode(): void
    {
        // UD Jaya Display Mandiri has limit 20,000,000 and 3,601,384 used -> available 16,398,616
        $supplier = Supplier::where('name', 'UD Jaya Display Mandiri')->firstOrFail();

        $response = $this->postJson('/api/transactions', [
            'poNumber' => 'PO-TEST-OVER',
            'poDate' => now()->toDateString(),
            'supplierId' => $supplier->id,
            'category' => 'Display & Stand',
            'itemDesc' => 'Order Melebihi Plafon',
            'qty' => 100,
            'unit' => 'Pcs',
            'amount' => 25000000,
            'status' => PurchaseTransaction::STATUS_BELUM_SJ,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseMissing('purchase_transactions', ['po_number' => 'PO-TEST-OVER']);
    }

    public function test_full_purchase_lifecycle_and_limit_restoration_in_sql(): void
    {
        $supplier = Supplier::where('name', 'UD Jaya Display Mandiri')->firstOrFail();

        // 1. Create PO within limit (5,000,000)
        $createRes = $this->postJson('/api/transactions', [
            'poNumber' => 'PO-TEST-FLOW',
            'poDate' => now()->toDateString(),
            'supplierId' => $supplier->id,
            'category' => 'Display & Stand',
            'itemDesc' => 'Roll Banner Test SQL',
            'qty' => 10,
            'unit' => 'Pcs',
            'amount' => 5000000,
            'status' => PurchaseTransaction::STATUS_BELUM_SJ,
        ]);
        $createRes->assertStatus(201);

        $tx = PurchaseTransaction::where('po_number', 'PO-TEST-FLOW')->firstOrFail();
        $this->assertEquals(PurchaseTransaction::STATUS_BELUM_SJ, $tx->status);

        // 2. Terima Surat Jalan -> BELUM_FAKTUR
        $sjRes = $this->postJson("/api/transactions/{$tx->id}/surat-jalan", [
            'sjNumber' => 'SJ-TEST-01',
            'sjDate' => now()->toDateString(),
            'adjustedAmount' => 5000000,
            'note' => 'Diterima lengkap',
        ]);
        $sjRes->assertStatus(200);
        $tx->refresh();
        $this->assertEquals(PurchaseTransaction::STATUS_BELUM_FAKTUR, $tx->status);
        $this->assertEquals('SJ-TEST-01', $tx->sj_number);

        // 3. Input Faktur -> SUDAH_FAKTUR
        $invRes = $this->postJson("/api/transactions/{$tx->id}/faktur", [
            'invoiceNumber' => 'INV-TEST-01',
            'invoiceDate' => now()->toDateString(),
            'dueDate' => now()->addDays(14)->toDateString(),
            'adjustedAmount' => 5000000,
        ]);
        $invRes->assertStatus(200);
        $tx->refresh();
        $this->assertEquals(PurchaseTransaction::STATUS_SUDAH_FAKTUR, $tx->status);

        // 4. Partial Payment (2,000,000)
        $pay1 = $this->postJson("/api/transactions/{$tx->id}/payments", [
            'payAmount' => 2000000,
            'payDate' => now()->toDateString(),
            'method' => 'Transfer BCA',
        ]);
        $pay1->assertStatus(200);
        $tx->refresh();
        $this->assertEquals(PurchaseTransaction::STATUS_SUDAH_FAKTUR, $tx->status);
        $this->assertEquals(2000000, $tx->paid_amount);
        $this->assertEquals(3000000, $tx->outstanding_amount);

        // 5. Final Payment (3,000,000) -> LUNAS
        $pay2 = $this->postJson("/api/transactions/{$tx->id}/payments", [
            'payAmount' => 3000000,
            'payDate' => now()->toDateString(),
            'method' => 'Transfer BCA',
        ]);
        $pay2->assertStatus(200);
        $tx->refresh();
        $this->assertEquals(PurchaseTransaction::STATUS_LUNAS, $tx->status);
        $this->assertEquals(0, $tx->outstanding_amount);
        $this->assertCount(2, $tx->payments);
        $this->assertGreaterThanOrEqual(5, $tx->timelines()->count());

        // 6. Revert Paid -> SUDAH_FAKTUR
        $revert = $this->postJson("/api/transactions/{$tx->id}/revert-paid");
        $revert->assertStatus(200);
        $tx->refresh();
        $this->assertEquals(PurchaseTransaction::STATUS_SUDAH_FAKTUR, $tx->status);
        $this->assertEquals(0, $tx->paid_amount);
    }

    public function test_warn_policy_requires_override_reason_and_allows_when_provided(): void
    {
        $this->putJson('/api/settings', [
            'globalLimitMode' => 'manual',
            'globalLimit' => 220000000,
            'overlimitPolicy' => 'warn',
            'warningThresholdPct' => 85,
        ])->assertStatus(200);

        $supplier = Supplier::where('name', 'UD Jaya Display Mandiri')->firstOrFail();

        // Missing overrideReason -> 422
        $this->postJson('/api/transactions', [
            'poNumber' => 'PO-WARN-1',
            'poDate' => now()->toDateString(),
            'supplierId' => $supplier->id,
            'category' => 'Display & Stand',
            'itemDesc' => 'Urgent Order',
            'qty' => 50,
            'unit' => 'Pcs',
            'amount' => 25000000,
            'status' => PurchaseTransaction::STATUS_BELUM_SJ,
        ])->assertStatus(422);

        // With overrideReason -> 201
        $this->postJson('/api/transactions', [
            'poNumber' => 'PO-WARN-2',
            'poDate' => now()->toDateString(),
            'supplierId' => $supplier->id,
            'category' => 'Display & Stand',
            'itemDesc' => 'Urgent Order Approved',
            'qty' => 50,
            'unit' => 'Pcs',
            'amount' => 25000000,
            'status' => PurchaseTransaction::STATUS_BELUM_SJ,
            'overrideReason' => 'Disetujui Owner untuk proyek tender',
        ])->assertStatus(201);
    }

    public function test_csv_and_json_exports_work_from_sql(): void
    {
        $csv = $this->get('/export/csv');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', $csv->headers->get('content-type'));

        $json = $this->get('/export/json');
        $json->assertStatus(200);
        $decoded = json_decode($json->getContent(), true);
        $this->assertArrayHasKey('settings', $decoded);
        $this->assertArrayHasKey('suppliers', $decoded);
        $this->assertArrayHasKey('transactions', $decoded);
    }
}
