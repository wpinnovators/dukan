<?php

namespace App\Actions\Inventory;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The single entry point for changing stock: writes a ledger row and updates the product's cached stock.
 */
class RecordStockMovement
{
    /**
     * @param  int  $quantityPieces  Signed quantity: positive adds stock, negative removes it.
     */
    public function handle(
        Product $product,
        StockMovementType $type,
        int $quantityPieces,
        ?User $user = null,
        ?string $note = null,
        ?Model $reference = null,
        int|float|string|null $unitCost = null,
        ?CarbonInterface $occurredAt = null,
    ): StockMovement {
        if ($quantityPieces === 0) {
            throw new InvalidArgumentException('A stock movement must change the quantity.');
        }

        return DB::transaction(function () use ($product, $type, $quantityPieces, $user, $note, $reference, $unitCost, $occurredAt) {
            $locked = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            $movement = new StockMovement([
                'product_id' => $locked->id,
                'type' => $type,
                'quantity_pieces' => $quantityPieces,
                'unit_cost' => $unitCost,
                'user_id' => $user?->id,
                'note' => $note,
                'occurred_at' => $occurredAt ?? now(),
            ]);

            if ($reference) {
                $movement->reference()->associate($reference);
            }

            $movement->save();

            $locked->increment('stock_pieces', $quantityPieces);

            $product->setRawAttributes($locked->fresh()->getAttributes(), true);

            return $movement->setRelation('product', $product);
        });
    }
}
