<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BudgetSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BudgetControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierLimitCapTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsSuperadmin(): User
    {
        $user = User::where('username', 'superadmin')->firstOrFail();
        $this->actingAs($user);
        return $user;
    }

    public function test_dashboard_renders_total_cap_and_supplier_plafon_elements(): void
    {
        $this->actingAsSuperadmin();
        $branch = Branch::defaultBranch();
        BudgetSetting::forBranch($branch->id)->update(['global_limit' => 220000000]);
        Supplier::create(['branch_id' => $branch->id, 'name' => 'Supplier A', 'limit_amount' => 100000000, 'top_days' => 30]);
        Supplier::create(['branch_id' => $branch->id, 'name' => 'Supplier B', 'limit_amount' => 70000000, 'top_days' => 30]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Batasan Limit Total');
        $response->assertSee('Total Plafon Seluruh Supplier (Disetting)');
        $response->assertSee('id="dashGlobalLimitCap"', false);
        $response->assertSee('id="dashTotalSupplierLimit"', false);
        $response->assertSee('id="dashAllocationRemaining"', false);
    }

    public function test_effective_global_limit_is_sum_of_suppliers_capped_at_total_limit(): void
    {
        $service = app(BudgetControlService::class);
        $branch = Branch::defaultBranch();
        BudgetSetting::forBranch($branch->id)->update(['global_limit' => 200000000]);

        $s1 = Supplier::create(['branch_id' => $branch->id, 'name' => 'Supplier A', 'limit_amount' => 80000000, 'top_days' => 30]);
        Supplier::create(['branch_id' => $branch->id, 'name' => 'Supplier B', 'limit_amount' => 70000000, 'top_days' => 30]);

        // Sum = 150jt <= Cap 200jt => Effective = 150jt
        $this->assertSame(200000000, $service->getGlobalLimitCap(null, $branch->id));
        $this->assertSame(150000000, $service->getTotalSupplierLimit($branch->id));
        $this->assertSame(150000000, $service->getEffectiveGlobalLimit(null, $branch->id));

        $state = $service->getBootstrapState($branch->id);
        $this->assertSame(200000000, $state['settings']['globalLimit']);
        $this->assertSame(150000000, $state['settings']['totalSupplierLimit']);
        $this->assertSame(150000000, $state['settings']['effectiveGlobalLimit']);
        $this->assertSame(50000000, $state['settings']['remainingAllocation']);

        // Lowering Batasan Limit Total below supplier sum (150jt -> 120jt) caps effective limit to 120jt
        BudgetSetting::forBranch($branch->id)->update(['global_limit' => 120000000]);
        $this->assertSame(120000000, $service->getEffectiveGlobalLimit(null, $branch->id));

        // Validate budget impact uses effective capped limit (120jt)
        $impact = $service->validateBudgetImpact($s1->id, 130000000);
        $this->assertSame(120000000, $impact['global']['limit']);
        $this->assertSame(120000000, $impact['global']['cap']);
        $this->assertSame(150000000, $impact['global']['totalSupplierLimit']);
        $this->assertTrue($impact['global']['isOver']);
        $this->assertSame(10000000, $impact['global']['overBy']);
    }

    public function test_supplier_store_and_update_enforce_total_limit_cap(): void
    {
        $this->actingAsSuperadmin();
        $branch = Branch::defaultBranch();
        BudgetSetting::forBranch($branch->id)->update(['global_limit' => 200000000]);
        $supA = Supplier::create(['branch_id' => $branch->id, 'name' => 'Supplier A', 'limit_amount' => 120000000, 'top_days' => 30]);

        $headers = ['X-Active-Branch' => (string) $branch->id];

        // Adding Supplier B with 90jt exceeds 200jt cap (120 + 90 = 210jt) -> 422
        $resOver = $this->withHeaders($headers)->postJson('/api/suppliers', [
            'name' => 'Supplier B',
            'limit' => 90000000,
            'topDays' => 30,
        ]);
        $resOver->assertStatus(422);

        // Adding Supplier B with 80jt fits exactly (120 + 80 = 200jt) -> 201
        $resOk = $this->withHeaders($headers)->postJson('/api/suppliers', [
            'name' => 'Supplier B',
            'limit' => 80000000,
            'topDays' => 30,
        ]);
        $resOk->assertStatus(201);
        $this->assertSame(200000000, $resOk->json('state.settings.totalSupplierLimit'));
        $this->assertSame(0, $resOk->json('state.settings.remainingAllocation'));

        // Updating Supplier A to 130jt exceeds cap -> 422
        $resUpdateOver = $this->withHeaders($headers)->putJson("/api/suppliers/{$supA->id}", [
            'name' => 'Supplier A',
            'limit' => 130000000,
            'topDays' => 30,
        ]);
        $resUpdateOver->assertStatus(422);

        // Lowering Batasan Limit Total to 150jt via API succeeds
        $resCapLower = $this->withHeaders($headers)->putJson('/api/settings', [
            'globalLimit' => 150000000,
            'overlimitPolicy' => 'block',
            'warningThresholdPct' => 85,
        ]);
        $resCapLower->assertStatus(200);
        $this->assertSame(150000000, $resCapLower->json('state.settings.effectiveGlobalLimit'));
        $this->assertSame(200000000, $resCapLower->json('state.settings.totalSupplierLimit'));

        // While total (200jt) > cap (150jt), reducing Supplier A from 120jt to 100jt is allowed
        $resReduce = $this->withHeaders($headers)->putJson("/api/suppliers/{$supA->id}", [
            'name' => 'Supplier A',
            'limit' => 100000000,
            'topDays' => 30,
        ]);
        $resReduce->assertStatus(200);
        $this->assertSame(180000000, $resReduce->json('state.settings.totalSupplierLimit'));
    }

    public function test_all_snaprint_digital_printing_categories_are_populated_in_category_selector(): void
    {
        $this->actingAsSuperadmin();
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('id="scopeCategory"', false);
        $response->assertSee('id="poCategory"', false);

        $bootstrap = $this->getJson('/api/bootstrap');
        $bootstrap->assertStatus(200);
        $categories = $bootstrap->json('categories');
        $this->assertCount(14, $categories);
        foreach (BudgetControlService::DEFAULT_CATEGORIES as $cat) {
            $this->assertContains($cat, $categories);
        }

        // Delete one category and sync defaults back
        $this->deleteJson('/api/categories', ['name' => 'Tekstil, Sublimasi & DTF'])->assertStatus(200);
        $sync = $this->postJson('/api/categories/sync-defaults');
        $sync->assertStatus(200);
        $this->assertSame(1, $sync->json('added'));
        $this->assertContains('Tekstil, Sublimasi & DTF', $sync->json('state.categories'));
    }
}
