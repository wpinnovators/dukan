<?php

namespace App\Http\Resources;

use App\Models\HomeExpense;
use App\Models\HomeExpenseItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin HomeExpense
 */
class HomeExpenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'requested_by' => $this->requested_by,
            'expense_date' => $this->expense_date->toDateString(),
            'total' => $this->total,
            'note' => $this->note,
            'recorded_by' => $this->whenLoaded('recorder', fn () => $this->recorder ? ['id' => $this->recorder->id, 'name' => $this->recorder->name] : null),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (HomeExpenseItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'unit' => $item->product?->unit?->name,
                'pieces_per_unit' => $item->product?->pieces_per_unit,
                'quantity_pieces' => $item->quantity_pieces,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ])),
        ];
    }
}
