<?php

namespace App\Actions\Inventory;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;

/**
 * Opening stock, manual corrections, and returns to the supplier.
 */
class AdjustStock
{
    public function __construct(private RecordStockMovement $recordStockMovement) {}

    /**
     * @param  int  $units  Whole units (boxes); may be negative for an adjustment.
     * @param  int  $pieces  Loose pieces; may be negative for an adjustment.
     */
    public function handle(Product $product, User $user, StockMovementType $type, int $units, int $pieces, ?string $note = null): StockMovement
    {
        $quantity = $units * max(1, $product->pieces_per_unit) + $pieces;

        // Opening stock always adds; a return to the supplier always removes.
        $quantity = match ($type) {
            StockMovementType::Opening => abs($quantity),
            StockMovementType::Return => -abs($quantity),
            default => $quantity,
        };

        return $this->recordStockMovement->handle(
            product: $product,
            type: $type,
            quantityPieces: $quantity,
            user: $user,
            note: $note,
        );
    }
}
