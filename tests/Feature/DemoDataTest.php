<?php

namespace Tests\Feature;

use App\Actions\Home\HomeExpenseReport;
use App\Actions\Khata\KhataDueList;
use App\Actions\Reports\BookerReorderReport;
use App\Enums\CashClosingStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\Brand;
use App\Models\CashClosing;
use App\Models\HomeExpense;
use App\Models\KhataAccount;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->travelTo('2026-12-09 15:00');
        User::factory()->administrator()->create();
        User::factory()->salesman()->count(2)->create();
    }

    public function test_demo_data_covers_every_feature_and_scenario(): void
    {
        $this->artisan('dukan:demo-data')->assertSuccessful();

        // Catalog and stock
        $this->assertGreaterThanOrEqual(30, Product::count());
        $this->assertGreaterThanOrEqual(1, Brand::where('is_active', false)->count());
        $this->assertGreaterThanOrEqual(1, Brand::where('is_active', true)->doesntHave('bookers')->count());
        $this->assertGreaterThanOrEqual(3, Product::where('is_active', true)->lowStock()->count());
        $this->assertGreaterThanOrEqual(1, Product::where('is_active', true)->where('stock_pieces', 0)->count());
        $this->assertSame(0, Product::where('stock_pieces', '<', 0)->count(), 'No product should end with negative stock');
        $this->assertGreaterThan(200, StockMovement::where('type', 'box_opened')->count());
        foreach (['opening', 'purchase', 'home_expense', 'adjustment', 'return'] as $type) {
            $this->assertTrue(StockMovement::where('type', $type)->exists(), "Missing {$type} movements");
        }

        // Cached stock matches the ledger
        foreach (Product::all() as $product) {
            $this->assertSame((int) $product->stockMovements()->sum('quantity_pieces'), $product->stock_pieces, $product->name);
        }

        // Purchasing in every state, payables with a settled and an unpaid brand
        foreach (PurchaseOrderStatus::cases() as $status) {
            $this->assertTrue(PurchaseOrder::where('status', $status)->exists(), "Missing {$status->value} order");
        }
        $balances = Brand::query()->withBalance()->has('ledgerEntries')->get()->pluck('balance', 'name')->map(fn ($balance) => round((float) $balance, 2));
        $this->assertSame(0.0, $balances['Hilal Foods']);
        $this->assertGreaterThan(0, $balances['Coca-Cola']);

        // What to order today has suggestions
        $groups = app(BookerReorderReport::class)->handle(CarbonImmutable::today());
        $this->assertNotEmpty($groups);
        $this->assertGreaterThan(0, collect($groups)->sum(fn (array $group) => count($group['items'])));

        // Khata: due soon, overdue, over limit, settled
        $due = app(KhataDueList::class)->handle(CarbonImmutable::today());
        $this->assertNotEmpty($due['due_soon']);
        $this->assertNotEmpty($due['overdue']);
        $accounts = KhataAccount::query()->withBalance()->get();
        $this->assertTrue($accounts->contains(fn (KhataAccount $a) => (float) $a->monthly_limit > 0 && (float) $a->balance > (float) $a->monthly_limit));
        $this->assertTrue($accounts->contains(fn (KhataAccount $a) => $a->is_active && (float) $a->balance === 0.0));
        $this->assertTrue($accounts->contains(fn (KhataAccount $a) => ! $a->is_active));

        // Cash: about a month of counts, today left to count, finalized and pending days
        $this->assertGreaterThanOrEqual(25, CashClosing::count());
        $this->assertFalse(CashClosing::whereDate('closing_date', today())->exists());
        $this->assertTrue(CashClosing::where('status', CashClosingStatus::Finalized)->exists());
        $this->assertTrue(CashClosing::where('status', CashClosingStatus::Submitted)->exists());
        $this->assertSame(0, CashClosing::where('gross_sales', '<=', 0)->count());

        // Home expenses: last month over the allowance, this month partly used, both items and cash
        $report = app(HomeExpenseReport::class);
        $this->assertTrue($report->handle(CarbonImmutable::today()->subMonthNoOverflow())['is_over_allowance']);
        $thisMonth = $report->handle(CarbonImmutable::today());
        $this->assertGreaterThan(0, $thisMonth['total']);
        $this->assertFalse($thisMonth['is_over_allowance']);
        $this->assertTrue(HomeExpense::where('type', 'items')->exists());
        $this->assertTrue(HomeExpense::where('type', 'cash')->exists());
    }

    public function test_demo_data_is_only_loaded_once(): void
    {
        $this->artisan('dukan:demo-data')->assertSuccessful();
        $products = Product::count();
        $movements = StockMovement::count();

        $this->artisan('dukan:demo-data')->expectsOutputToContain('already loaded')->assertSuccessful();

        $this->assertSame($products, Product::count());
        $this->assertSame($movements, StockMovement::count());
    }

    public function test_clear_deletes_shop_data_but_keeps_staff(): void
    {
        $this->artisan('dukan:demo-data')->assertSuccessful();

        $this->artisan('dukan:demo-data', ['--clear' => true, '--force' => true])->assertSuccessful();

        $this->assertSame(0, Product::count());
        $this->assertSame(0, Brand::count());
        $this->assertSame(0, KhataAccount::count());
        $this->assertSame(0, CashClosing::count());
        $this->assertSame(3, User::count());
    }

    public function test_reset_loads_fresh_demo_data(): void
    {
        $this->artisan('dukan:demo-data')->assertSuccessful();

        $this->artisan('dukan:demo-data', ['--reset' => true, '--force' => true])->assertSuccessful();

        $this->assertGreaterThanOrEqual(30, Product::count());
        $this->assertSame(1, PurchaseOrder::where('status', PurchaseOrderStatus::Cancelled)->count());
    }
}
