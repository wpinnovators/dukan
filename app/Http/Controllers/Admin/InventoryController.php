<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\AdjustStock;
use App\Actions\Inventory\OpenBox;
use App\Enums\Permission;
use App\Enums\StockMovementType;
use App\Http\Controllers\Api\V1\InventoryController as ApiInventoryController;
use App\Http\Controllers\Api\V1\ProductController as ApiProductController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustStockRequest;
use App\Http\Requests\Inventory\OpenBoxRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::ViewStockReports->value);

        return Inertia::render('admin/inventory/index', [
            'products' => ApiProductController::filtered($request)
                ->where('is_active', true)
                ->with('brand', 'unit')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(50)
                ->withQueryString()
                ->through(fn (Product $product) => (new ProductResource($product))->resolve()),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'low_stock' => $request->boolean('low_stock'),
            ],
            'adjustmentTypes' => collect([StockMovementType::Opening, StockMovementType::Adjustment, StockMovementType::Return])
                ->map(fn (StockMovementType $type) => ['value' => $type->value, 'label' => $type->label()])
                ->all(),
        ]);
    }

    public function movements(Request $request): Response
    {
        Gate::authorize(Permission::ViewStockReports->value);

        return Inertia::render('admin/inventory/movements', [
            'movements' => ApiInventoryController::filteredMovements($request)
                ->with('product.unit', 'user')
                ->paginate(50)
                ->withQueryString()
                ->through(fn (StockMovement $movement) => (new StockMovementResource($movement))->resolve()),
            'filters' => [
                'type' => $request->string('type')->toString(),
                'from' => $request->string('from')->toString(),
                'to' => $request->string('to')->toString(),
                'product_id' => $request->string('product_id')->toString(),
            ],
            'types' => collect(StockMovementType::cases())
                ->map(fn (StockMovementType $type) => ['value' => $type->value, 'label' => $type->label()])
                ->all(),
        ]);
    }

    public function openBox(OpenBoxRequest $request, OpenBox $openBox): RedirectResponse
    {
        $product = $request->product();

        abort_if($product === null, 404);

        $openBox->handle($product, $request->user(), $request->integer('units', 1), $request->input('note'));

        $this->flashResult($product, __('Opened :count :unit of :name.', [
            'count' => $request->integer('units', 1),
            'unit' => $product->unit->name ?? 'box',
            'name' => $product->name,
        ]));

        return back();
    }

    public function adjust(AdjustStockRequest $request, Product $product, AdjustStock $adjustStock): RedirectResponse
    {
        $adjustStock->handle(
            $product,
            $request->user(),
            StockMovementType::from($request->string('type')->toString()),
            $request->integer('units'),
            $request->integer('pieces'),
            $request->input('note'),
        );

        $this->flashResult($product, __('Stock for :name updated.', ['name' => $product->name]));

        return back();
    }

    private function flashResult(Product $product, string $message): void
    {
        Inertia::flash('toast', $product->stock_pieces < 0
            ? ['type' => 'warning', 'message' => $message.' '.__('Stock is now below zero — please check the count.')]
            : ['type' => 'success', 'message' => $message]);
    }
}
