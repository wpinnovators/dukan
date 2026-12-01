<?php

namespace Tests\Feature\Admin;

use App\Models\Booker;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin.brands.index', 'admin/brands/index'])]
    #[TestWith(['admin.bookers.index', 'admin/bookers/index'])]
    #[TestWith(['admin.suppliers.index', 'admin/suppliers/index'])]
    #[TestWith(['admin.products.index', 'admin/products/index'])]
    #[TestWith(['admin.lookups.index', 'admin/lookups/index'])]
    public function test_salesmen_can_open_catalog_pages(string $route, string $component): void
    {
        $this->actingAs(User::factory()->salesman()->create())
            ->get(route($route))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    }

    public function test_the_product_list_can_show_only_low_stock(): void
    {
        Product::factory()->withStock(0)->create(['name' => 'Empty', 'reorder_level_units' => 1]);
        Product::factory()->withStock(500)->create(['name' => 'Plenty', 'reorder_level_units' => 1]);

        $this->actingAs(User::factory()->salesman()->create())
            ->get(route('admin.products.index', ['low_stock' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Empty'));
    }

    public function test_unticking_every_brand_on_the_booker_form_clears_them(): void
    {
        $booker = Booker::factory()->create();
        $booker->brands()->attach(Brand::factory()->create());

        $this->actingAs(User::factory()->salesman()->create())
            ->put(route('admin.bookers.update', $booker), [
                'name' => $booker->name,
                'visit_days' => ['2'],
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.bookers.index'));

        $this->assertSame(0, $booker->brands()->count());
        $this->assertSame([2], $booker->fresh()->visit_days);
    }

    public function test_deleting_a_brand_with_products_shows_an_error_instead(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->administrator()->create())
            ->from(route('admin.brands.index'))
            ->delete(route('admin.brands.destroy', $product->brand_id))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertModelExists($product->brand);
    }
}
