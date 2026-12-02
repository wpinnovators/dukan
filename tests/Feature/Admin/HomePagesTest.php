<?php

namespace Tests\Feature\Admin;

use App\Models\HomeExpense;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_salesmen_see_entries_but_not_the_allowance_report(): void
    {
        HomeExpense::factory()->create(['requested_by' => 'Ejaz']);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.home.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/home/index')
                ->has('expenses', 1)
                ->where('report', null)
                ->where('people', ['Ejaz']));
    }

    public function test_administrators_see_the_allowance_report(): void
    {
        HomeExpense::factory()->create(['total' => 25000]);

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.home.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.total', 25000)
                ->where('report.remaining', 75000));
    }

    public function test_items_taken_home_from_the_panel_redirect_to_the_month(): void
    {
        $product = Product::factory()->withStock(5)->create(['pieces_per_unit' => 1]);

        $this->actingAs(User::factory()->salesman()->create())
            ->post(route('admin.home.items'), [
                'requested_by' => 'Zia',
                'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit' => 'piece']],
            ])
            ->assertRedirect(route('admin.home.index', ['month' => now()->format('Y-m')]));

        $this->assertSame(3, $product->fresh()->stock_pieces);
    }
}
