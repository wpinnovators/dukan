<?php

namespace Tests\Feature\Api;

use App\Models\Booker;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_salesmen_can_add_a_brand(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.brands.store'), ['name' => 'Hilal Foods', 'company' => 'Hilal Group'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Hilal Foods');

        $this->assertDatabaseHas('brands', ['name' => 'Hilal Foods', 'is_active' => true]);
    }

    public function test_brand_names_must_be_unique(): void
    {
        Brand::factory()->create(['name' => 'Unilever']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.brands.store'), ['name' => 'Unilever'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);
    }

    public function test_a_booker_is_linked_to_brands_and_visit_days(): void
    {
        $unilever = Brand::factory()->create();
        $hilal = Brand::factory()->create();

        $response = $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.bookers.store'), [
                'name' => 'Aslam',
                'phone' => '03001112233',
                'visit_days' => [1, 4],
                'brand_ids' => [$unilever->id, $hilal->id],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.visit_day_names', ['Monday', 'Thursday'])
            ->assertJsonCount(2, 'data.brands');
        $this->assertEqualsCanonicalizing(
            [$unilever->id, $hilal->id],
            Booker::firstOrFail()->brands()->pluck('brands.id')->all(),
        );
    }

    public function test_a_booker_needs_at_least_one_valid_visit_day(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.bookers.store'), ['name' => 'Aslam', 'visit_days' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['visit_days' => 'Choose at least one visit day.']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.bookers.store'), ['name' => 'Aslam', 'visit_days' => [7]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['visit_days.0']);
    }

    public function test_bookers_can_be_filtered_by_visit_day(): void
    {
        Booker::factory()->visitsOn([1])->create(['name' => 'Monday Booker']);
        Booker::factory()->visitsOn([3, 5])->create(['name' => 'Wednesday Booker']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.bookers.index', ['visiting_on' => 3]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Wednesday Booker');
    }

    public function test_salesmen_can_add_a_product_with_stock_in_boxes(): void
    {
        $brand = Brand::factory()->create();
        $unit = Unit::factory()->create(['name' => 'Box (Dabba)']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.products.store'), [
                'brand_id' => $brand->id,
                'unit_id' => $unit->id,
                'name' => 'Candyland Toffee',
                'barcode' => '8964000000011',
                'unit_barcode' => '8964000000028',
                'pieces_per_unit' => 30,
                'cost_price' => 250,
                'sale_price' => 10,
                'reorder_level_units' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('data.stock_pieces', 0)
            ->assertJsonPath('data.unit.name', 'Box (Dabba)')
            ->assertJsonPath('data.is_low_stock', true);
    }

    public function test_a_barcode_cannot_reuse_another_products_box_barcode(): void
    {
        $existing = Product::factory()->create(['unit_barcode' => '8964000000028']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.products.store'), [
                'brand_id' => $existing->brand_id,
                'unit_id' => $existing->unit_id,
                'name' => 'Duplicate',
                'barcode' => '8964000000028',
                'pieces_per_unit' => 1,
                'cost_price' => 10,
                'sale_price' => 10,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['barcode']);
    }

    public function test_scanning_a_barcode_finds_the_product_and_says_which_code_matched(): void
    {
        $product = Product::factory()->create(['barcode' => '111', 'unit_barcode' => '222']);
        $user = User::factory()->salesman()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson(route('api.v1.products.barcode', '222'))
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('matched', 'unit');

        $this->actingAs($user, 'sanctum')
            ->getJson(route('api.v1.products.barcode', '111'))
            ->assertJsonPath('matched', 'piece');

        $this->actingAs($user, 'sanctum')
            ->getJson(route('api.v1.products.barcode', '999'))
            ->assertNotFound()
            ->assertJsonPath('message', 'No product has this barcode.');
    }

    public function test_low_stock_filter_returns_products_at_or_below_their_reorder_level(): void
    {
        Product::factory()->withStock(60)->create(['name' => 'At level', 'pieces_per_unit' => 30, 'reorder_level_units' => 2]);
        Product::factory()->withStock(90)->create(['name' => 'Above level', 'pieces_per_unit' => 30, 'reorder_level_units' => 2]);
        Product::factory()->withStock(0)->create(['name' => 'No reorder level', 'reorder_level_units' => 0]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->getJson(route('api.v1.products.index', ['low_stock' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'At level')
            ->assertJsonPath('data.0.stock_units', 2);
    }

    public function test_salesmen_cannot_delete_catalog_records(): void
    {
        $brand = Brand::factory()->create();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->deleteJson(route('api.v1.brands.destroy', $brand))
            ->assertForbidden();
    }

    public function test_a_brand_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->deleteJson(route('api.v1.brands.destroy', $product->brand_id))
            ->assertConflict()
            ->assertJsonPath('message', 'This brand has products. Deactivate it instead.');

        $this->assertModelExists($product->brand);
    }

    public function test_administrators_can_delete_an_unused_brand(): void
    {
        $brand = Brand::factory()->create();

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->deleteJson(route('api.v1.brands.destroy', $brand))
            ->assertNoContent();

        $this->assertModelMissing($brand);
    }
}
