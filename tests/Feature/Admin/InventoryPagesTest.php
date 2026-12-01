<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InventoryPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_inventory_page_lists_active_products_only(): void
    {
        Product::factory()->create(['name' => 'Rice']);
        Product::factory()->create(['name' => 'Discontinued', 'is_active' => false]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/inventory/index')
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Rice'));
    }

    public function test_opening_a_box_from_the_panel_redirects_back(): void
    {
        $product = Product::factory()->withStock(24)->create(['pieces_per_unit' => 24]);

        $this->actingAs(User::factory()->salesman()->create())
            ->from(route('admin.inventory.index'))
            ->post(route('admin.inventory.open-box'), ['product_id' => $product->id])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(0, $product->fresh()->stock_pieces);
    }

    public function test_the_movements_page_renders(): void
    {
        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.inventory.movements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/inventory/movements')->has('types', 6));
    }
}
