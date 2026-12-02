<?php

namespace Tests\Feature\Api;

use App\Enums\HomeExpenseType;
use App\Models\HomeExpense;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_salesmen_record_items_taken_home_at_sale_price_and_stock_goes_down(): void
    {
        $oil = Product::factory()->withStock(24)->create(['name' => 'Cooking oil 1L', 'pieces_per_unit' => 12, 'sale_price' => 550]);
        $flour = Product::factory()->withStock(10)->create(['name' => 'Flour 10kg', 'pieces_per_unit' => 1, 'sale_price' => 1200]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.home.items'), [
                'requested_by' => 'Ejaz',
                'items' => [
                    ['product_id' => $oil->id, 'quantity' => 2],
                    ['product_id' => $flour->id, 'quantity' => 1, 'unit' => 'unit'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'items')
            ->assertJsonPath('data.total', '2300.00')
            ->assertJsonPath('data.items.0.line_total', '1100.00');

        $this->assertSame(22, $oil->fresh()->stock_pieces);
        $this->assertSame(9, $flour->fresh()->stock_pieces);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $oil->id, 'type' => 'home_expense', 'quantity_pieces' => -2]);
    }

    public function test_a_whole_box_can_be_taken_home(): void
    {
        $tea = Product::factory()->withStock(48)->create(['pieces_per_unit' => 24, 'sale_price' => 10]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.home.items'), [
                'requested_by' => 'Mairaj',
                'items' => [['product_id' => $tea->id, 'quantity' => 1, 'unit' => 'unit']],
            ])
            ->assertCreated()
            ->assertJsonPath('data.total', '240.00');

        $this->assertSame(24, $tea->fresh()->stock_pieces);
    }

    public function test_items_need_a_requested_person_and_at_least_one_item(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.home.items'), ['items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['requested_by', 'items']);
    }

    public function test_only_administrators_withdraw_cash(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.home.cash'), ['requested_by' => 'Ejaz', 'amount' => 5000])
            ->assertForbidden();

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.home.cash'), ['requested_by' => 'Ejaz', 'amount' => 5000, 'note' => 'Medicine'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'cash')
            ->assertJsonPath('data.total', '5000.00');
    }

    public function test_deleting_an_items_entry_returns_the_stock(): void
    {
        $product = Product::factory()->withStock(10)->create(['pieces_per_unit' => 1, 'sale_price' => 100]);
        $admin = User::factory()->administrator()->create();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson(route('api.v1.home.items'), ['requested_by' => 'Ejaz', 'items' => [['product_id' => $product->id, 'quantity' => 3]]])
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')->deleteJson(route('api.v1.home.destroy', $id))->assertNoContent();

        $this->assertSame(10, $product->fresh()->stock_pieces);
        $this->assertDatabaseMissing('home_expenses', ['id' => $id]);
    }

    public function test_the_monthly_report_compares_spending_with_the_allowance(): void
    {
        $this->travelTo('2026-12-20 12:00');
        $admin = User::factory()->administrator()->create();

        HomeExpense::factory()->create(['type' => HomeExpenseType::Items, 'requested_by' => 'Ejaz', 'expense_date' => '2026-12-02', 'total' => 30000]);
        HomeExpense::factory()->create(['type' => HomeExpenseType::Cash, 'requested_by' => 'Mairaj', 'expense_date' => '2026-12-09', 'total' => 80000]);
        HomeExpense::factory()->create(['type' => HomeExpenseType::Cash, 'requested_by' => 'Ejaz', 'expense_date' => '2026-11-30', 'total' => 99999]);

        $this->actingAs($admin, 'sanctum')
            ->getJson(route('api.v1.reports.home', ['month' => '2026-12']))
            ->assertOk()
            ->assertJsonPath('allowance', 100000)
            ->assertJsonPath('items_total', 30000)
            ->assertJsonPath('cash_total', 80000)
            ->assertJsonPath('total', 110000)
            ->assertJsonPath('remaining', -10000)
            ->assertJsonPath('is_over_allowance', true)
            ->assertJsonPath('weeks.0.from', '2026-12-01')
            ->assertJsonPath('weeks.0.to', '2026-12-06')
            ->assertJsonPath('weeks.0.total', 30000)
            ->assertJsonPath('weeks.1.total', 80000)
            ->assertJsonPath('by_person.0.requested_by', 'Mairaj');
    }

    public function test_salesmen_cannot_see_the_home_expense_report(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.reports.home'))
            ->assertForbidden();
    }
}
