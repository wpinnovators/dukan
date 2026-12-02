<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Product::class);

        return ProductResource::collection(
            static::filtered($request)
                ->with('brand', 'category', 'unit')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate($request->integer('per_page', 25)),
        );
    }

    public function store(ProductRequest $request): ProductResource
    {
        return new ProductResource(Product::create($request->validated())->syncImagesFrom($request)->load('brand', 'category', 'unit'));
    }

    public function show(Product $product): ProductResource
    {
        Gate::authorize('view', $product);

        return new ProductResource($product->load('brand', 'category', 'unit'));
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());
        $product->syncImagesFrom($request);

        return new ProductResource($product->load('brand', 'category', 'unit'));
    }

    public function destroy(Product $product): Response
    {
        Gate::authorize('delete', $product);

        abort_if($product->stockMovements()->exists(), 409, __('This product has stock history. Deactivate it instead.'));

        $product->delete();

        return response()->noContent();
    }

    /**
     * Look up a product by scanning its piece or box barcode.
     */
    public function barcode(string $code): JsonResponse
    {
        Gate::authorize('viewAny', Product::class);

        $product = Product::findByBarcode($code);

        abort_if($product === null, 404, __('No product has this barcode.'));

        return response()->json([
            'data' => new ProductResource($product->load('brand', 'category', 'unit')),
            'matched' => $product->unit_barcode === $code ? 'unit' : 'piece',
        ]);
    }

    /**
     * Shared product list filters (search, brand, category, active, low stock).
     *
     * @return Builder<Product>
     */
    public static function filtered(Request $request): Builder
    {
        return Product::query()
            ->search($request->string('search')->toString())
            ->when($request->filled('brand_id'), fn (Builder $query) => $query->where('brand_id', $request->integer('brand_id')))
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->has('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->boolean('low_stock'), fn (Builder $query) => $query->lowStock());
    }
}
