<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesNestedResources;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Delivery
 */
class DeliveryResource extends JsonResource
{
    use ResolvesNestedResources;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'purchase_order_id' => $this->purchase_order_id,
            'invoice_no' => $this->invoice_no,
            'received_on' => $this->received_on->toDateString(),
            'total' => $this->total,
            'note' => $this->note,
            'supplier' => $this->nested('supplier', SupplierResource::class, $request),
            'received_by' => $this->whenLoaded('receiver', fn () => $this->receiver ? ['id' => $this->receiver->id, 'name' => $this->receiver->name] : null),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (DeliveryItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product' => $item->relationLoaded('product') ? static::resolveNested($item->product, ProductResource::class, $request) : null,
                'quantity_units' => $item->quantity_units,
                'unit_cost' => $item->unit_cost,
                'line_total' => $item->line_total,
            ])),
        ];
    }
}
