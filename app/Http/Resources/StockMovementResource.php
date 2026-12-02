<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesNestedResources;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StockMovement
 */
class StockMovementResource extends JsonResource
{
    use ResolvesNestedResources;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'quantity_pieces' => $this->quantity_pieces,
            'unit_cost' => $this->unit_cost,
            'note' => $this->note,
            'occurred_at' => $this->occurred_at->toIso8601String(),
            'user' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null),
            'product' => $this->nested('product', ProductResource::class, $request),
        ];
    }
}
