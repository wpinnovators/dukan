<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $purchase_order_id
 * @property int $product_id
 * @property int $quantity_units
 * @property int $received_units
 * @property string $unit_cost
 */
#[Fillable(['product_id', 'quantity_units', 'received_units', 'unit_cost'])]
class PurchaseOrderItem extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'received_units' => 0,
    ];

    protected function casts(): array
    {
        return [
            'quantity_units' => 'integer',
            'received_units' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
