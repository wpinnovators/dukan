<?php

namespace App\Actions\Inventory;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;

/**
 * Record that one or more boxes/cartons were opened for loose sale.
 * Loose piece sales are not recorded; the whole box leaves stock when it is opened.
 */
class OpenBox
{
    public function __construct(private RecordStockMovement $recordStockMovement) {}

    public function handle(Product $product, User $user, int $units = 1, ?string $note = null): StockMovement
    {
        return $this->recordStockMovement->handle(
            product: $product,
            type: StockMovementType::BoxOpened,
            quantityPieces: -($units * max(1, $product->pieces_per_unit)),
            user: $user,
            note: $note,
        );
    }
}
