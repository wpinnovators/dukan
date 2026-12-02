<?php

namespace Tests\Feature\Api;

use App\Enums\PurchaseOrderStatus;
use App\Models\Booker;
use App\Models\Brand;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Booker, 1: Product}
     */
    private function bookerWithProduct(array $productAttributes = []): array
    {
        $brand = Brand::factory()->create();
        $booker = Booker::factory()->create();
        $booker->brands()->attach($brand);

        return [$booker, Product::factory()->create(['brand_id' => $brand->id, 'pieces_per_unit' => 24, 'cost_price' => 480, ...$productAttributes])];
    }

    public function test_salesmen_can_place_an_order_with_a_booker(): void
    {
        [$booker, $product] = $this->bookerWithProduct();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.purchase-orders.store'), [
                'booker_id' => $booker->id,
                'items' => [['product_id' => $product->id, 'quantity_units' => 3]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'ordered')
            ->assertJsonPath('data.items.0.unit_cost', '480.00')
            ->assertJsonPath('data.total', 1440);
    }

    public function test_an_order_can_only_contain_the_bookers_brands(): void
    {
        [$booker] = $this->bookerWithProduct();
        $otherBrandProduct = Product::factory()->create();

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.purchase-orders.store'), [
                'booker_id' => $booker->id,
                'items' => [['product_id' => $otherBrandProduct->id, 'quantity_units' => 1]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.product_id' => "This product is not from one of the booker's brands."]);
    }

    public function test_receiving_a_delivery_adds_stock_bills_the_brand_and_updates_cost(): void
    {
        [$booker, $product] = $this->bookerWithProduct();
        $supplier = Supplier::factory()->create();
        $order = PurchaseOrder::factory()->create(['booker_id' => $booker->id]);
        $order->items()->create(['product_id' => $product->id, 'quantity_units' => 5, 'unit_cost' => 480]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.deliveries.store'), [
                'purchase_order_id' => $order->id,
                'supplier_id' => $supplier->id,
                'invoice_no' => 'INV-77',
                'items' => [['product_id' => $product->id, 'quantity_units' => 5, 'unit_cost' => 500]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.total', '2500.00');

        $product->refresh();
        $this->assertSame(120, $product->stock_pieces);
        $this->assertSame('500.00', $product->cost_price);
        $this->assertSame(PurchaseOrderStatus::Received, $order->fresh()->status);
        $this->assertDatabaseHas('brand_ledger_entries', ['brand_id' => $product->brand_id, 'type' => 'bill', 'amount' => 2500, 'note' => 'Invoice INV-77']);
        $this->assertSame(2500.0, $product->brand->outstandingBalance());
    }

    public function test_a_short_delivery_leaves_the_order_partially_received(): void
    {
        [$booker, $product] = $this->bookerWithProduct();
        $order = PurchaseOrder::factory()->create(['booker_id' => $booker->id]);
        $order->items()->create(['product_id' => $product->id, 'quantity_units' => 5, 'unit_cost' => 480]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.deliveries.store'), [
                'purchase_order_id' => $order->id,
                'items' => [['product_id' => $product->id, 'quantity_units' => 2, 'unit_cost' => 480]],
            ])
            ->assertCreated();

        $order->refresh();
        $this->assertSame(PurchaseOrderStatus::PartiallyReceived, $order->status);
        $this->assertSame(2, $order->items()->first()->received_units);
    }

    public function test_a_delivery_with_several_brands_bills_each_brand_separately(): void
    {
        $first = Product::factory()->create(['pieces_per_unit' => 10]);
        $second = Product::factory()->create(['pieces_per_unit' => 10]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.deliveries.store'), [
                'items' => [
                    ['product_id' => $first->id, 'quantity_units' => 1, 'unit_cost' => 100],
                    ['product_id' => $second->id, 'quantity_units' => 2, 'unit_cost' => 50],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.total', '200.00');

        $this->assertDatabaseHas('brand_ledger_entries', ['brand_id' => $first->brand_id, 'amount' => 100]);
        $this->assertDatabaseHas('brand_ledger_entries', ['brand_id' => $second->brand_id, 'amount' => 100]);
    }

    public function test_a_cancelled_order_cannot_receive_stock(): void
    {
        [$booker, $product] = $this->bookerWithProduct();
        $order = PurchaseOrder::factory()->create(['booker_id' => $booker->id, 'status' => PurchaseOrderStatus::Cancelled]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.deliveries.store'), [
                'purchase_order_id' => $order->id,
                'items' => [['product_id' => $product->id, 'quantity_units' => 1, 'unit_cost' => 1]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['purchase_order_id' => 'This order is cancelled and cannot receive more stock.']);

        $this->assertSame(0, $product->fresh()->stock_pieces);
    }

    public function test_an_order_with_nothing_received_can_be_cancelled(): void
    {
        [$booker] = $this->bookerWithProduct();
        $order = PurchaseOrder::factory()->create(['booker_id' => $booker->id]);

        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->postJson(route('api.v1.purchase-orders.cancel', $order))
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_administrators_record_payments_that_reduce_the_balance(): void
    {
        $brand = Brand::factory()->create();
        $brand->ledgerEntries()->create(['type' => 'bill', 'amount' => 5000, 'entry_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.payables.store', $brand), ['type' => 'payment', 'amount' => 3000, 'method' => 'cash'])
            ->assertCreated()
            ->assertJsonPath('balance', 2000);

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->getJson(route('api.v1.payables.index'))
            ->assertOk()
            ->assertJsonPath('data.0.balance', 2000)
            ->assertJsonPath('total_outstanding', 2000);
    }

    public function test_a_payment_must_be_positive(): void
    {
        $brand = Brand::factory()->create();

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->postJson(route('api.v1.payables.store', $brand), ['type' => 'payment', 'amount' => -10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_salesmen_cannot_see_or_record_payables(): void
    {
        $brand = Brand::factory()->create();
        $salesman = User::factory()->salesman()->create();

        $this->actingAs($salesman, 'sanctum')->getJson(route('api.v1.payables.index'))->assertForbidden();
        $this->actingAs($salesman, 'sanctum')
            ->postJson(route('api.v1.payables.store', $brand), ['type' => 'payment', 'amount' => 10])
            ->assertForbidden();
    }
}
