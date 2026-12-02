<?php

namespace Tests\Feature\Admin;

use App\Actions\Inventory\OpenBox;
use App\Models\Booker;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Nested relations must reach the pages as plain arrays/objects, not wrapped in {"data": …},
 * otherwise list pages crash in the browser (e.g. "brands.map is not a function").
 */
class NestedPropsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->administrator()->create();
        $this->brand = Brand::factory()->create(['name' => 'Hilal Foods']);

        $booker = Booker::factory()->visitsOn([now()->dayOfWeek])->create(['name' => 'Aslam']);
        $booker->brands()->attach($this->brand);
        $supplier = Supplier::factory()->create(['name' => 'Rashid']);
        $supplier->brands()->attach($this->brand);
    }

    public function test_brands_list_nested_bookers_and_suppliers_as_arrays(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.brands.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('brands.data.0.bookers.0.name', 'Aslam')
                ->where('brands.data.0.suppliers.0.name', 'Rashid'));
    }

    public function test_bookers_and_suppliers_list_their_brands_as_arrays(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.bookers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('bookers.data.0.brands.0.name', 'Hilal Foods'));

        $this->actingAs($this->admin)
            ->get(route('admin.suppliers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('suppliers.data.0.brands.0.name', 'Hilal Foods'));

        $booker = Booker::firstOrFail();
        $this->actingAs($this->admin)
            ->get(route('admin.bookers.edit', $booker))
            ->assertInertia(fn (Assert $page) => $page->where('booker.brands.0.id', $this->brand->id));
    }

    public function test_products_and_movements_include_their_brand_and_unit_directly(): void
    {
        $product = Product::factory()->withStock(48)->create(['brand_id' => $this->brand->id, 'reorder_level_units' => 5]);
        app(OpenBox::class)->handle($product, $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.brand.name', 'Hilal Foods')
                ->where('products.data.0.unit.name', $product->unit->name));

        $this->actingAs($this->admin)
            ->get(route('admin.inventory.movements'))
            ->assertInertia(fn (Assert $page) => $page->where('movements.data.0.product.name', $product->name));
    }

    public function test_the_reorder_report_lists_booker_brands_as_an_array(): void
    {
        Product::factory()->withStock(0)->create(['brand_id' => $this->brand->id, 'reorder_level_units' => 1]);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.reorder'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('groups.0.booker.brands.0.name', 'Hilal Foods')
                ->where('groups.0.items.0.product.unit.name', fn ($name) => is_string($name)));
    }
}
