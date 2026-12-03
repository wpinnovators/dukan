<?php

namespace App\Actions\Purchasing;

use App\Actions\Inventory\RecordStockMovement;
use App\Enums\LedgerEntryType;
use App\Enums\StockMovementType;
use App\Models\BrandLedgerEntry;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Receive stock from a supplier:
 *  - adds stock (purchase movements) and updates each product's latest cost,
 *  - marks quantities received on the purchase order (short deliveries leave it partially received),
 *  - posts a bill to each brand's payable ledger.
 */
class ReceiveDelivery
{
    public function __construct(private RecordStockMovement $recordStockMovement) {}

    /**
     * @param  array<string, mixed>  $data  Validated by DeliveryRequest (purchase_order_id?, supplier_id?, invoice_no?, received_on?, note?, items[product_id, quantity_units, unit_cost]).
     */
    public function handle(array $data, User $user): Delivery
    {
        /** @var PurchaseOrder|null $order */
        $order = isset($data['purchase_order_id']) ? PurchaseOrder::query()->findOrFail((int) $data['purchase_order_id']) : null;

        if ($order && ! $order->isOpen()) {
            throw ValidationException::withMessages([
                'purchase_order_id' => __('This order is :status and cannot receive more stock.', ['status' => strtolower($order->status->label())]),
            ]);
        }

        return DB::transaction(function () use ($data, $user, $order) {
            $delivery = Delivery::create([
                'purchase_order_id' => $order?->id,
                'supplier_id' => $data['supplier_id'] ?? null,
                'invoice_no' => $data['invoice_no'] ?? null,
                'received_on' => $data['received_on'] ?? now()->toDateString(),
                'note' => $data['note'] ?? null,
                'received_by' => $user->id,
                'total' => 0,
            ]);

            $products = Product::query()->whereIn('id', array_column($data['items'], 'product_id'))->get()->keyBy('id');
            $billsByBrand = [];

            foreach ($data['items'] as $item) {
                $product = $products[$item['product_id']];
                $lineTotal = round($item['quantity_units'] * (float) $item['unit_cost'], 2);

                $delivery->items()->create([
                    'product_id' => $product->id,
                    'quantity_units' => $item['quantity_units'],
                    'unit_cost' => $item['unit_cost'],
                    'line_total' => $lineTotal,
                ]);

                $this->recordStockMovement->handle(
                    product: $product,
                    type: StockMovementType::Purchase,
                    quantityPieces: $item['quantity_units'] * max(1, $product->pieces_per_unit),
                    user: $user,
                    reference: $delivery,
                    unitCost: $item['unit_cost'],
                    occurredAt: $delivery->received_on->isToday() ? now() : $delivery->received_on->setTime(11, 0),
                );

                $product->forceFill(['cost_price' => $item['unit_cost']])->save();

                $order?->items()->where('product_id', $product->id)->increment('received_units', $item['quantity_units']);

                $billsByBrand[$product->brand_id] = ($billsByBrand[$product->brand_id] ?? 0) + $lineTotal;
            }

            foreach ($billsByBrand as $brandId => $amount) {
                $entry = new BrandLedgerEntry([
                    'brand_id' => $brandId,
                    'type' => LedgerEntryType::Bill,
                    'amount' => $amount,
                    'entry_date' => $delivery->received_on,
                    'note' => $delivery->invoice_no ? __('Invoice :no', ['no' => $delivery->invoice_no]) : __('Delivery #:id', ['id' => $delivery->id]),
                    'user_id' => $user->id,
                ]);
                $entry->reference()->associate($delivery);
                $entry->save();
            }

            $delivery->update(['total' => array_sum($billsByBrand)]);
            $order?->refreshStatus();

            return $delivery->load('items.product.unit', 'supplier', 'purchaseOrder');
        });
    }
}
