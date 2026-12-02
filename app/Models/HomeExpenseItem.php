<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $home_expense_id
 * @property int $product_id
 * @property int $quantity_pieces
 * @property string $unit_price
 * @property string $line_total
 */
#[Fillable(['product_id', 'quantity_pieces', 'unit_price', 'line_total'])]
class HomeExpenseItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_pieces' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
