<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BudgetSetting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiBranchAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_api_returns_401(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->getJson('/api/bootstrap')->assertStatus(401);
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke Dashboard');
    }

    public function test_superadmin_can_login_with_configured_username_and_password(): void
    {
        $bad = $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'wrongpassword',
        ]);
        $bad->assertSessionHasErrors('username');
        $this->assertGuest();

        $ok = $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'dukuhzamrud@j7',
        ]);
        $ok->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertSame('superadmin', auth()->user()->username);
        $this->assertTrue(auth()->user()->isSuperadmin());
    }

    public function test_superadmin_can_create_branch_with_username_and_branch_isolation_is_enforced(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $pusat = Branch::defaultBranch();
        BudgetSetting::forBranch($pusat->id)->update(['global_limit' => 50000000]);
        $pusatSup = Supplier::create([
            'branch_id' => $pusat->id,
            'name' => 'Supplier Pusat',
            'limit_amount' => 30000000,
            'top_days' => 30,
        ]);

        // Superadmin creates Branch #2 with username cabang_tambun
        $resBranch = $this->actingAs($superadmin)->postJson('/api/branches', [
            'name' => 'Snaprint Tambun',
            'code' => 'TAMBUN',
            'globalLimit' => 80000000,
            'username' => 'cabang_tambun',
            'password' => 'tambun123',
            'picName' => 'Admin Tambun',
        ]);
        $resBranch->assertStatus(201);
        $tambunId = (int) $resBranch->json('branchId');

        // Superadmin adds a supplier to Branch #2
        $resSupTambun = $this->actingAs($superadmin)
            ->withHeaders(['X-Active-Branch' => (string) $tambunId])
            ->postJson('/api/suppliers', [
                'name' => 'Supplier Tambun',
                'limit' => 45000000,
                'topDays' => 14,
            ]);
        $resSupTambun->assertStatus(201);

        // Superadmin consolidated view (ALL) aggregates both branches
        $allState = $this->actingAs($superadmin)->getJson('/api/bootstrap?branch_id=ALL');
        $allState->assertStatus(200);
        $this->assertSame('ALL', $allState->json('activeBranchId'));
        $this->assertSame(130000000, $allState->json('settings.globalLimit')); // 50jt + 80jt
        $this->assertSame(75000000, $allState->json('settings.totalSupplierLimit')); // 30jt + 45jt
        $this->assertCount(2, $allState->json('suppliers'));

        // Logout superadmin, login as cabang_tambun
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'username' => 'cabang_tambun',
            'password' => 'tambun123',
        ])->assertRedirect('/');

        // Branch admin ONLY sees Tambun data even if requesting ALL or Pusat branch_id
        $tambunState = $this->getJson("/api/bootstrap?branch_id={$pusat->id}");
        $tambunState->assertStatus(200);
        $this->assertSame((string) $tambunId, $tambunState->json('activeBranchId'));
        $this->assertCount(1, $tambunState->json('suppliers'));
        $this->assertSame('Supplier Tambun', $tambunState->json('suppliers.0.name'));

        // Branch admin CANNOT access superadmin branch management or edit Pusat's supplier
        $this->postJson('/api/branches', [
            'name' => 'Hack Branch',
            'code' => 'HACK',
            'username' => 'hacker',
            'password' => 'password123',
        ])->assertStatus(403);

        $this->putJson("/api/suppliers/{$pusatSup->id}", [
            'name' => 'Hacked Supplier',
            'limit' => 1000000,
            'topDays' => 30,
        ])->assertStatus(403);
    }

    public function test_payment_invoice_html_and_pdf_download_with_lunas_stamp_and_branch_isolation(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $pusat = Branch::defaultBranch();
        BudgetSetting::forBranch($pusat->id)->update(['global_limit' => 100000000]);
        $sup = Supplier::create([
            'branch_id' => $pusat->id,
            'name' => 'PT Sinar Media',
            'limit_amount' => 50000000,
            'top_days' => 30,
        ]);

        // Create PO with status SUDAH_FAKTUR and pay it in full -> LUNAS
        $createRes = $this->actingAs($superadmin)
            ->withHeaders(['X-Active-Branch' => (string) $pusat->id])
            ->postJson('/api/transactions', [
                'poNumber' => 'PO-PUSAT-2026-099',
                'poDate' => '2026-12-20',
                'supplierId' => $sup->id,
                'category' => 'Flexi & Banner',
                'itemDesc' => 'Flexi Korea 440gr 3.2m x 50m',
                'qty' => 10,
                'unit' => 'Roll',
                'amount' => 15750000,
                'status' => 'SUDAH_FAKTUR',
                'invoiceNumber' => 'INV-SM-0099',
            ]);
        $createRes->assertStatus(201);
        $txId = $createRes->json('state.transactions.0.id');

        $payRes = $this->actingAs($superadmin)
            ->withHeaders(['X-Active-Branch' => (string) $pusat->id])
            ->postJson("/api/transactions/{$txId}/payments", [
                'payAmount' => 15750000,
                'payDate' => '2026-12-22',
                'method' => 'Transfer BCA',
                'note' => 'Bukti TF #9901',
            ]);
        $payRes->assertStatus(200);

        // HTML Preview shows FAKTUR PEMBAYARAN, TANDA BUKTI PELUNASAN FAKTUR, LUNAS, and Terbilang
        $htmlRes = $this->actingAs($superadmin)->get("/transactions/{$txId}/faktur-pembayaran");
        $htmlRes->assertStatus(200);
        $htmlRes->assertSee('FAKTUR PEMBAYARAN');
        $htmlRes->assertSee('TANDA BUKTI PELUNASAN FAKTUR');
        $htmlRes->assertSee('LUNAS');
        $htmlRes->assertSee('Lima Belas Juta Tujuh Ratus Lima Puluh Ribu Rupiah');
        $htmlRes->assertSee('INV-SM-0099');

        // PDF Download returns valid binary PDF with LUNAS filename
        $pdfRes = $this->actingAs($superadmin)->get("/transactions/{$txId}/faktur-pembayaran/pdf");
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('_LUNAS.pdf', (string) $pdfRes->headers->get('Content-Disposition'));
        $content = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringEndsWith('%%EOF', $content);
        $this->assertGreaterThan(1200, strlen($content));

        // Branch B user cannot view or download Branch A's invoice/PDF
        $branchB = Branch::create(['code' => 'CAB-B', 'name' => 'Snaprint Cabang B', 'is_active' => true]);
        $userB = User::create([
            'name' => 'Admin B',
            'username' => 'cabang_b',
            'email' => 'cabang_b@snaprint.local',
            'password' => 'password123',
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $branchB->id,
            'is_active' => true,
        ]);

        $this->actingAs($userB)->get("/transactions/{$txId}/faktur-pembayaran")->assertStatus(403);
        $this->actingAs($userB)->get("/transactions/{$txId}/faktur-pembayaran/pdf")->assertStatus(403);
    }
}
