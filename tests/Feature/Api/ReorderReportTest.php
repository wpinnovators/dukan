<?php

namespace Tests\Feature\Api;

use App\Enums\StockMovementType;
use App\Models\Booker;
use App\Models\Brand;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderReportTest extends TestCase
{
    use RefreshDatabase;

    /** 2026-12-07 is a Monday. */
    private const MONDAY = '2026-12-07';

    private function weeklyMondayBooker(): array
    {
        $brand = Brand::factory()->create();
        $booker = Booker::factory()->visitsOn([1])->create(['name' => 'Monday Booker']);
        $booker->brands()->attach($brand);

        return [$booker, $brand];
    }

    private function openBoxes(Product $product, int $boxes, string $date): void
    {
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'type' => StockMovementType::BoxOpened,
            'quantity_pieces' => -$boxes * $product->pieces_per_unit,
            'occurred_at' => $date,
        ]);
    }

    public function test_suggests_enough_boxes_to_last_until_the_next_visit(): void
    {
        $this->travelTo(self::MONDAY.' 10:00');
        [, $brand] = $this->weeklyMondayBooker();
        // 28 boxes used in 28 days = 1 per day; next visit in 7 days → target 7; 2 in stock → order 5.
        $product = Product::factory()->withStock(2 * 30)->create(['brand_id' => $brand->id, 'pieces_per_unit' => 30, 'reorder_level_units' => 0, 'cost_price' => 300]);
        $this->openBoxes($product, 28, '2026-11-20');

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.reports.reorder', ['date' => self::MONDAY]))
            ->assertOk()
            ->assertJsonPath('weekday', 'Monday')
            ->assertJsonPath('data.0.booker.name', 'Monday Booker')
            ->assertJsonPath('data.0.next_visit_in_days', 7)
            ->assertJsonPath('data.0.items.0.daily_usage_units', 1)
            ->assertJsonPath('data.0.items.0.suggested_units', 5)
            ->assertJsonPath('data.0.estimated_total', 1500);
    }

    public function test_units_already_on_order_are_subtracted(): void
    {
        $this->travelTo(self::MONDAY.' 10:00');
        [$booker, $brand] = $this->weeklyMondayBooker();
        $product = Product::factory()->withStock(0)->create(['brand_id' => $brand->id, 'pieces_per_unit' => 10, 'reorder_level_units' => 3]);
        $order = PurchaseOrder::factory()->create(['booker_id' => $booker->id]);
        $order->items()->create(['product_id' => $product->id, 'quantity_units' => 1, 'unit_cost' => 10]);

        // Reorder level 3 → target 4; 0 in stock, 1 on order → suggest 3.
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.reports.reorder', ['date' => self::MONDAY]))
            ->assertJsonPath('data.0.items.0.pending_units', 1)
            ->assertJsonPath('data.0.items.0.suggested_units', 3);
    }

    public function test_products_with_enough_stock_are_not_listed(): void
    {
        $this->travelTo(self::MONDAY.' 10:00');
        [, $brand] = $this->weeklyMondayBooker();
        Product::factory()->withStock(500)->create(['brand_id' => $brand->id, 'pieces_per_unit' => 10, 'reorder_level_units' => 2]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.reports.reorder', ['date' => self::MONDAY]))
            ->assertJsonCount(0, 'data.0.items');
    }

    public function test_only_bookers_visiting_that_day_are_included(): void
    {
        $this->weeklyMondayBooker();
        Booker::factory()->visitsOn([3])->create();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.reports.reorder', ['date' => self::MONDAY]))
            ->assertJsonCount(1, 'data');
    }
}
