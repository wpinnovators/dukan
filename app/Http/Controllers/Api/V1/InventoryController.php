<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Inventory\AdjustStock;
use App\Actions\Inventory\OpenBox;
use App\Enums\Permission;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustStockRequest;
use App\Http\Requests\Inventory\OpenBoxRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class InventoryController extends Controller
{
    /**
     * "Opened one more box" — removes whole boxes from stock. Accepts a product id or a scanned barcode.
     */
    public function openBox(OpenBoxRequest $request, OpenBox $openBox): JsonResponse
    {
        $product = $request->product();

        abort_if($product === null, 404, __('No product has this barcode.'));

        $movement = $openBox->handle($product, $request->user(), $request->integer('units', 1), $request->input('note'));

        return $this->movementResponse($movement);
    }

    /**
     * Opening stock, corrections after a count, and returns to the supplier (administrators).
     */
    public function adjust(AdjustStockRequest $request, Product $product, AdjustStock $adjustStock): JsonResponse
    {
        $movement = $adjustStock->handle(
            $product,
            $request->user(),
            StockMovementType::from($request->string('type')->toString()),
            $request->integer('units'),
            $request->integer('pieces'),
            $request->input('note'),
        );

        return $this->movementResponse($movement);
    }

    /**
     * The stock ledger, newest first.
     */
    public function movements(Request $request): AnonymousResourceCollection
    {
        Gate::authorize(Permission::ViewStockReports->value);

        return StockMovementResource::collection(
            static::filteredMovements($request)
                ->with('product.unit', 'user')
                ->paginate($request->integer('per_page', 50)),
        );
    }

    /**
     * Products at or below their reorder level.
     */
    public function lowStock(): AnonymousResourceCollection
    {
        Gate::authorize(Permission::ViewStockReports->value);

        return ProductResource::collection(
            Product::query()->where('is_active', true)->lowStock()->with('brand', 'unit')->orderBy('name')->get(),
        );
    }

    /**
     * Shared ledger filters: product, type, user, date range.
     *
     * @return Builder<StockMovement>
     */
    public static function filteredMovements(Request $request): Builder
    {
        return StockMovement::query()
            ->when($request->filled('product_id'), fn (Builder $query) => $query->where('product_id', $request->integer('product_id')))
            ->when($request->filled('type'), fn (Builder $query) => $query->where('type', $request->string('type')->toString()))
            ->when($request->filled('user_id'), fn (Builder $query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('occurred_at', '>=', $request->date('from')?->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('occurred_at', '<=', $request->date('to')?->endOfDay()))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');
    }

    private function movementResponse(StockMovement $movement): JsonResponse
    {
        $product = $movement->product->load('brand', 'unit');

        return response()->json([
            'data' => new StockMovementResource($movement),
            'product' => new ProductResource($product),
            'warning' => $product->stock_pieces < 0
                ? __('Stock for :name is now below zero. Please check the count.', ['name' => $product->name])
                : null,
        ], 201);
    }
}
