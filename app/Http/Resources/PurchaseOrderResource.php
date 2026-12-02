<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesNestedResources;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PurchaseOrder
 */
class PurchaseOrderResource extends JsonResource
{
    use ResolvesNestedResources;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'order_date' => $this->order_date->toDateString(),
            'expected_date' => $this->expected_date?->toDateString(),
            'note' => $this->note,
            'booker' => $this->nested('booker', BookerResource::class, $request),
            'items_count' => $this->whenCounted('items'),
            'total' => $this->whenLoaded('items', fn () => round($this->items->sum(fn (PurchaseOrderItem $item) => $item->quantity_units * (float) $item->unit_cost), 2)),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (PurchaseOrderItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product' => $item->relationLoaded('product') ? static::resolveNested($item->product, ProductResource::class, $request) : null,
                'quantity_units' => $item->quantity_units,
                'received_units' => $item->received_units,
                'outstanding_units' => max(0, $item->quantity_units - $item->received_units),
                'unit_cost' => $item->unit_cost,
                'line_total' => round($item->quantity_units * (float) $item->unit_cost, 2),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
