<?php

namespace Tests\Feature\Admin;

use App\Enums\StockMovementType;
use App\Models\Booker;
use App\Models\Brand;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PurchasingPagesTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin.purchase-orders.index', 'admin/purchasing/orders/index'])]
    #[TestWith(['admin.purchase-orders.create', 'admin/purchasing/orders/form'])]
    #[TestWith(['admin.deliveries.index', 'admin/purchasing/deliveries/index'])]
    #[TestWith(['admin.deliveries.create', 'admin/purchasing/deliveries/form'])]
    #[TestWith(['admin.reports.reorder', 'admin/reports/reorder'])]
    public function test_salesmen_can_open_purchasing_pages(string $route, string $component): void
    {
        $this->actingAs(User::factory()->salesman()->create())
            ->get(route($route))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    }

    public function test_salesmen_cannot_open_payables(): void
    {
        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.payables.index'))
            ->assertForbidden();
    }

    public function test_a_new_order_for_a_booker_is_prefilled_from_the_reorder_suggestion(): void
    {
        $brand = Brand::factory()->create();
        $booker = Booker::factory()->create();
        $booker->brands()->attach($brand);
        $product = Product::factory()->withStock(0)->create(['brand_id' => $brand->id, 'reorder_level_units' => 2, 'cost_price' => 300]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.purchase-orders.create', ['booker_id' => $booker->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('prefill.booker_id', (string) $booker->id)
                ->where('prefill.items.0.product_id', $product->id)
                ->where('prefill.items.0.quantity_units', 3));
    }

    public function test_receiving_from_an_order_prefills_only_what_is_outstanding(): void
    {
        $order = PurchaseOrder::factory()->create();
        $product = Product::factory()->create();
        $order->items()->create(['product_id' => $product->id, 'quantity_units' => 5, 'received_units' => 2, 'unit_cost' => 100]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.deliveries.create', ['purchase_order_id' => $order->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.id', $order->id)
                ->where('prefill.0.quantity_units', 3));
    }

    public function test_administrators_see_the_brand_ledger(): void
    {
        $brand = Brand::factory()->create();
        $brand->ledgerEntries()->create(['type' => 'bill', 'amount' => 1200, 'entry_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.payables.show', $brand))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('balance', 1200)
                ->has('entries.data', 1));
    }

    public function test_the_reorder_page_counts_home_use_as_usage(): void
    {
        $this->travelTo('2026-12-07 09:00');
        $brand = Brand::factory()->create();
        $booker = Booker::factory()->visitsOn([1])->create();
        $booker->brands()->attach($brand);
        $product = Product::factory()->withStock(0)->create(['brand_id' => $brand->id, 'pieces_per_unit' => 1, 'reorder_level_units' => 0]);
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'type' => StockMovementType::HomeExpense,
            'quantity_pieces' => -28,
            'occurred_at' => '2026-12-01',
        ]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.reports.reorder', ['date' => '2026-12-07']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('groups.0.items.0.suggested_units', 7));
    }
}
