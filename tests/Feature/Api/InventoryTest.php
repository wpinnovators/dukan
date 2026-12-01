<?php

namespace Tests\Feature\Api;

use App\Actions\Inventory\OpenBox;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_a_box_removes_one_whole_box_from_stock(): void
    {
        $salesman = User::factory()->salesman()->create();
        $product = Product::factory()->withStock(90)->create(['pieces_per_unit' => 30]);

        $this->actingAs($salesman, 'sanctum')
            ->postJson(route('api.v1.inventory.open-box'), ['product_id' => $product->id])
            ->assertCreated()
            ->assertJsonPath('data.type', 'box_opened')
            ->assertJsonPath('data.quantity_pieces', -30)
            ->assertJsonPath('product.stock_units', 2)
            ->assertJsonPath('warning', null);

        $this->assertSame(60, $product->fresh()->stock_pieces);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $salesman->id,
            'type' => 'box_opened',
            'quantity_pieces' => -30,
        ]);
    }

    public function test_a_box_can_be_opened_by_scanning_its_barcode(): void
    {
        $product = Product::factory()->withStock(48)->create(['pieces_per_unit' => 12, 'unit_barcode' => 'BOX-123']);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.open-box'), ['barcode' => 'BOX-123', 'units' => 2])
            ->assertCreated()
            ->assertJsonPath('data.quantity_pieces', -24);

        $this->assertSame(24, $product->fresh()->stock_pieces);
    }

    public function test_an_unknown_barcode_returns_404(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.open-box'), ['barcode' => 'NOPE'])
            ->assertNotFound();

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_opening_a_box_with_no_stock_left_is_allowed_with_a_warning(): void
    {
        $product = Product::factory()->withStock(0)->create(['name' => 'Bubbles', 'pieces_per_unit' => 20]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.open-box'), ['product_id' => $product->id])
            ->assertCreated()
            ->assertJsonPath('warning', 'Stock for Bubbles is now below zero. Please check the count.');

        $this->assertSame(-20, $product->fresh()->stock_pieces);
    }

    public function test_open_box_needs_a_product_id_or_barcode(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.open-box'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id', 'barcode']);
    }

    public function test_administrators_can_enter_opening_stock_in_boxes_and_pieces(): void
    {
        $product = Product::factory()->create(['pieces_per_unit' => 24]);

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.adjust', $product), ['type' => 'opening', 'units' => 3, 'pieces' => 5])
            ->assertCreated()
            ->assertJsonPath('product.stock_units', 3)
            ->assertJsonPath('product.loose_pieces', 5);

        $this->assertSame(77, $product->fresh()->stock_pieces);
    }

    public function test_a_return_to_the_supplier_always_removes_stock(): void
    {
        $product = Product::factory()->withStock(48)->create(['pieces_per_unit' => 24]);

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.adjust', $product), ['type' => 'return', 'units' => 1])
            ->assertCreated();

        $this->assertSame(24, $product->fresh()->stock_pieces);
    }

    public function test_an_adjustment_can_remove_stock_and_needs_a_reason(): void
    {
        $admin = User::factory()->administrator()->create();
        $product = Product::factory()->withStock(30)->create(['pieces_per_unit' => 30]);

        $this->actingAs($admin, 'sanctum')
            ->postJson(route('api.v1.inventory.adjust', $product), ['type' => 'adjustment', 'pieces' => -4])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['note' => 'Explain why the stock is being adjusted.']);

        $this->actingAs($admin, 'sanctum')
            ->postJson(route('api.v1.inventory.adjust', $product), ['type' => 'adjustment', 'pieces' => -4, 'note' => 'Damaged'])
            ->assertCreated();

        $this->assertSame(26, $product->fresh()->stock_pieces);
    }

    public function test_an_adjustment_must_change_the_quantity(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.adjust', $product), ['type' => 'opening', 'units' => 0, 'pieces' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['units' => 'Enter a quantity in units or pieces.']);
    }

    public function test_purchases_cannot_be_entered_as_manual_adjustments(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.adjust', $product), ['type' => 'purchase', 'units' => 5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }

    public function test_salesmen_cannot_adjust_stock(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.inventory.adjust', $product), ['type' => 'opening', 'units' => 5])
            ->assertForbidden();
    }

    public function test_the_ledger_can_be_filtered_by_type_and_date(): void
    {
        $user = User::factory()->salesman()->create();
        $product = Product::factory()->withStock(500)->create();
        app(OpenBox::class)->handle($product, $user);
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'type' => StockMovementType::Purchase,
            'quantity_pieces' => 48,
            'occurred_at' => now()->subDays(10),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson(route('api.v1.inventory.movements', ['type' => 'box_opened', 'from' => now()->toDateString()]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type_label', 'Box opened')
            ->assertJsonPath('data.0.user.name', $user->name);
    }

    public function test_a_product_with_stock_history_cannot_be_deleted(): void
    {
        $product = Product::factory()->withStock(48)->create();
        app(OpenBox::class)->handle($product, User::factory()->salesman()->create());

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->deleteJson(route('api.v1.products.destroy', $product))
            ->assertConflict();
    }
}
