<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BudgetSetting;
use App\Models\MaterialCategory;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\TransactionPayment;
use App\Models\TransactionTimeline;
use App\Services\BudgetControlService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SnaprintDemoSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::defaultBranch();
        $this->seedForBranch($branch->id);
    }

    public function seedForBranch(int $branchId): void
    {
        $branch = Branch::findOrFail($branchId);
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $branch->code)) ?: 'SNP';

        DB::transaction(function () use ($branchId, $code) {
            $txIds = PurchaseTransaction::where('branch_id', $branchId)->pluck('id');
            if ($txIds->isNotEmpty()) {
                TransactionPayment::whereIn('purchase_transaction_id', $txIds)->delete();
                TransactionTimeline::whereIn('purchase_transaction_id', $txIds)->delete();
            }
            PurchaseTransaction::where('branch_id', $branchId)->delete();
            Supplier::where('branch_id', $branchId)->delete();

            $setting = BudgetSetting::forBranch($branchId);
            $setting->update([
                'company_name' => 'SNAPRINT',
                'global_limit_mode' => 'auto_sum',
                'global_limit' => 220000000,
                'overlimit_policy' => 'block',
                'warning_threshold_pct' => 85,
            ]);

            foreach (BudgetControlService::DEFAULT_CATEGORIES as $cat) {
                MaterialCategory::firstOrCreate(['name' => $cat]);
            }

            $sup1 = Supplier::create([
                'branch_id' => $branchId,
                'name' => 'PT Sinar Media Printindo',
                'pic' => 'Budi Santoso',
                'phone' => '0812-8801-2231',
                'limit_amount' => 95000000,
                'top_days' => 30,
            ]);

            $sup2 = Supplier::create([
                'branch_id' => $branchId,
                'name' => 'CV Graha Kertas Nusantara',
                'pic' => 'Rina Wijaya',
                'phone' => '0813-9902-4410',
                'limit_amount' => 65000000,
                'top_days' => 30,
            ]);

            $sup3 = Supplier::create([
                'branch_id' => $branchId,
                'name' => 'PT Indo Ink & Chemical',
                'pic' => 'Hendra Gunawan',
                'phone' => '0811-7745-8820',
                'limit_amount' => 40000000,
                'top_days' => 14,
            ]);

            $sup4 = Supplier::create([
                'branch_id' => $branchId,
                'name' => 'UD Jaya Display Mandiri',
                'pic' => 'Dewi Lestari',
                'phone' => '0815-6620-1190',
                'limit_amount' => 20000000,
                'top_days' => 14,
            ]);

            $today = Carbon::now('Asia/Jakarta');
            $d = fn (int $offset) => $today->copy()->addDays($offset)->toDateString();

            // 7. Paid history first (lowest ID so latest POs appear on top)
            $tx7 = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => "PO-{$code}-2026-000",
                'po_date' => $d(-35),
                'supplier_id' => $sup1->id,
                'category_name' => 'Flexi & Banner',
                'item_desc' => 'Flexi Korea 440gr Backlite 3.2m x 50m',
                'qty' => 12,
                'unit' => 'Roll',
                'amount' => 19500000,
                'paid_amount' => 19500000,
                'status' => PurchaseTransaction::STATUS_LUNAS,
                'sj_number' => 'SJ-SMP-8610',
                'sj_date' => $d(-33),
                'invoice_number' => 'INV-SMP-260041',
                'invoice_date' => $d(-32),
                'due_date' => $d(-2),
                'paid_date' => $d(-4),
                'payment_method' => 'Transfer BCA',
                'notes' => 'Sudah lunas tepat waktu — plafon kembali pulih',
            ]);
            $tx7->payments()->create([
                'payment_date' => $d(-4),
                'amount' => 19500000,
                'method' => 'Transfer BCA',
                'note' => 'Pelunasan penuh via Giro/Transfer',
            ]);
            $tx7->timelines()->createMany([
                ['event_time' => $d(-35) . ' 09:00', 'action' => 'PO Dibuat', 'detail' => 'Komitmen budget sebesar Rp 19.500.000'],
                ['event_time' => $d(-33) . ' 13:10', 'action' => 'Surat Jalan Diterima', 'detail' => 'No. SJ: SJ-SMP-8610'],
                ['event_time' => $d(-32) . ' 10:15', 'action' => 'Faktur Diinput', 'detail' => 'No. Faktur: INV-SMP-260041'],
                ['event_time' => $d(-4) . ' 15:00', 'action' => 'Pelunasan (Lunas)', 'detail' => 'Dibayar Rp 19.500.000 via Transfer BCA'],
            ]);

            $tx1 = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => "PO-{$code}-2026-001",
                'po_date' => $d(-22),
                'supplier_id' => $sup1->id,
                'category_name' => 'Flexi & Banner',
                'item_desc' => 'Flexi Frontlite China 280gr 3.2m x 70m',
                'qty' => 28,
                'unit' => 'Roll',
                'amount' => 42800000,
                'paid_amount' => 0,
                'status' => PurchaseTransaction::STATUS_SUDAH_FAKTUR,
                'sj_number' => 'SJ-SMP-8821',
                'sj_date' => $d(-20),
                'invoice_number' => 'INV-SMP-260112',
                'invoice_date' => $d(-19),
                'due_date' => $d(11),
                'notes' => 'Stok utama produksi outdoor bulan berjalan',
            ]);
            $tx1->timelines()->createMany([
                ['event_time' => $d(-22) . ' 09:15', 'action' => 'PO Dibuat', 'detail' => 'Komitmen budget sebesar Rp 42.800.000'],
                ['event_time' => $d(-20) . ' 14:20', 'action' => 'Surat Jalan Diterima', 'detail' => 'No. SJ: SJ-SMP-8821'],
                ['event_time' => $d(-19) . ' 10:05', 'action' => 'Faktur Diinput', 'detail' => 'No. Faktur: INV-SMP-260112'],
            ]);

            $tx2 = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => "PO-{$code}-2026-002",
                'po_date' => $d(-18),
                'supplier_id' => $sup2->id,
                'category_name' => 'Kertas & Art Carton',
                'item_desc' => 'Art Carton 260gr & Art Paper 150gr Plano',
                'qty' => 85,
                'unit' => 'Rim',
                'amount' => 28495848,
                'paid_amount' => 0,
                'status' => PurchaseTransaction::STATUS_SUDAH_FAKTUR,
                'sj_number' => 'SJ-GKN-4412',
                'sj_date' => $d(-16),
                'invoice_number' => 'INV-GKN-00921',
                'invoice_date' => $d(-15),
                'due_date' => $d(-1),
                'notes' => 'Kebutuhan cetak brosur & packaging korporat',
            ]);
            $tx2->timelines()->createMany([
                ['event_time' => $d(-18) . ' 11:00', 'action' => 'PO Dibuat', 'detail' => 'Komitmen budget sebesar Rp 28.495.848'],
                ['event_time' => $d(-16) . ' 15:40', 'action' => 'Surat Jalan Diterima', 'detail' => 'No. SJ: SJ-GKN-4412'],
                ['event_time' => $d(-15) . ' 09:30', 'action' => 'Faktur Diinput', 'detail' => 'No. Faktur: INV-GKN-00921'],
            ]);

            $tx3 = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => "PO-{$code}-2026-003",
                'po_date' => $d(-10),
                'supplier_id' => $sup3->id,
                'category_name' => 'Tinta & Solvent',
                'item_desc' => 'Tinta Eco-Solvent CMYK 1L + Cleaning Solution',
                'qty' => 40,
                'unit' => 'Botol',
                'amount' => 14600000,
                'paid_amount' => 0,
                'status' => PurchaseTransaction::STATUS_SUDAH_FAKTUR,
                'sj_number' => 'SJ-IIC-3019',
                'sj_date' => $d(-9),
                'invoice_number' => 'INV-IIC-8840',
                'invoice_date' => $d(-8),
                'due_date' => $d(6),
                'notes' => 'Restock tinta mesin indoor/outdoor',
            ]);
            $tx3->timelines()->createMany([
                ['event_time' => $d(-10) . ' 08:45', 'action' => 'PO Dibuat', 'detail' => 'Komitmen budget sebesar Rp 14.600.000'],
                ['event_time' => $d(-9) . ' 13:15', 'action' => 'Surat Jalan Diterima', 'detail' => 'No. SJ: SJ-IIC-3019'],
                ['event_time' => $d(-8) . ' 16:00', 'action' => 'Faktur Diinput', 'detail' => 'No. Faktur: INV-IIC-8840'],
            ]);

            $tx4 = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => "PO-{$code}-2026-004",
                'po_date' => $d(-6),
                'supplier_id' => $sup1->id,
                'category_name' => 'Sticker & Vinyl',
                'item_desc' => 'Sticker Vinyl Glossy Ritrama 1.27m x 50m',
                'qty' => 10,
                'unit' => 'Roll',
                'amount' => 11000000,
                'paid_amount' => 0,
                'status' => PurchaseTransaction::STATUS_SUDAH_FAKTUR,
                'sj_number' => 'SJ-SMP-8904',
                'sj_date' => $d(-5),
                'invoice_number' => 'INV-SMP-260189',
                'invoice_date' => $d(-4),
                'due_date' => $d(26),
                'notes' => 'Order khusus branding armada klien',
            ]);
            $tx4->timelines()->createMany([
                ['event_time' => $d(-6) . ' 10:20', 'action' => 'PO Dibuat', 'detail' => 'Komitmen budget sebesar Rp 11.000.000'],
                ['event_time' => $d(-5) . ' 15:10', 'action' => 'Surat Jalan Diterima', 'detail' => 'No. SJ: SJ-SMP-8904'],
                ['event_time' => $d(-4) . ' 11:45', 'action' => 'Faktur Diinput', 'detail' => 'No. Faktur: INV-SMP-260189'],
            ]);

            $tx5 = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => "PO-{$code}-2026-005",
                'po_date' => $d(-3),
                'supplier_id' => $sup4->id,
                'category_name' => 'Display & Stand',
                'item_desc' => 'Roll Up Banner Aluminium 85x200cm + X-Banner Fiber',
                'qty' => 35,
                'unit' => 'Pcs',
                'amount' => 3601384,
                'paid_amount' => 0,
                'status' => PurchaseTransaction::STATUS_BELUM_FAKTUR,
                'sj_number' => 'SJ-JDM-1102',
                'sj_date' => $d(-1),
                'notes' => 'Barang sudah diterima gudang, menunggu faktur pajak & tagihan',
            ]);
            $tx5->timelines()->createMany([
                ['event_time' => $d(-3) . ' 14:00', 'action' => 'PO Dibuat', 'detail' => 'Komitmen budget sebesar Rp 3.601.384'],
                ['event_time' => $d(-1) . ' 11:25', 'action' => 'Surat Jalan Diterima', 'detail' => 'No. SJ: SJ-JDM-1102'],
            ]);

            $tx6 = PurchaseTransaction::create([
                'branch_id' => $branchId,
                'po_number' => "PO-{$code}-2026-006",
                'po_date' => $d(0),
                'supplier_id' => $sup2->id,
                'category_name' => 'Laminasi & Finishing',
                'item_desc' => 'Plastik Laminasi Doff & Glossy Thermal 32cm',
                'qty' => 20,
                'unit' => 'Roll',
                'amount' => 4850000,
                'paid_amount' => 0,
                'status' => PurchaseTransaction::STATUS_BELUM_SJ,
                'notes' => 'PO baru dikirim ke supplier, estimasi kirim besok pagi',
            ]);
            $tx6->timelines()->create([
                'event_time' => $d(0) . ' 08:30',
                'action' => 'PO Dibuat',
                'detail' => 'Komitmen budget sebesar Rp 4.850.000 (Belum Ada Surat Jalan)',
            ]);
        });
    }
}
