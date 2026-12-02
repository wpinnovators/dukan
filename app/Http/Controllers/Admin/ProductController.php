<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\V1\ProductController as ApiProductController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Support\ListingStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        return Inertia::render('admin/products/index', [
            'products' => ApiProductController::filtered($request)
                ->with('brand', 'category', 'unit')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate($this->perPage($request))
                ->withQueryString()
                ->through(fn (Product $product) => (new ProductResource($product))->resolve()),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'brand_id' => $request->string('brand_id')->toString(),
                'low_stock' => $request->boolean('low_stock'),
            ],
            'options' => $this->options(),
            'stats' => ListingStats::products($request->user()),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Product::class);

        return Inertia::render('admin/products/form', ['product' => null, 'options' => $this->options()]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->validated())->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added.', ['name' => $product->name])]);

        return to_route('admin.products.index');
    }

    public function edit(Product $product): Response
    {
        Gate::authorize('update', $product);

        return Inertia::render('admin/products/form', [
            'product' => (new ProductResource($product))->resolve(),
            'options' => $this->options(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());
        $product->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was updated.', ['name' => $product->name])]);

        return to_route('admin.products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        if ($product->stockMovements()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This product has stock history. Deactivate it instead.')]);

            return back();
        }

        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed.', ['name' => $product->name])]);

        return to_route('admin.products.index');
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    private function options(): array
    {
        $toOptions = fn ($models) => $models
            ->map(fn ($model) => ['value' => (string) $model->id, 'label' => $model->name])
            ->values()
            ->all();

        return [
            'brands' => $toOptions(Brand::query()->orderBy('name')->get(['id', 'name'])),
            'categories' => $toOptions(Category::query()->orderBy('name')->get(['id', 'name'])),
            'units' => $toOptions(Unit::query()->orderBy('name')->get(['id', 'name'])),
        ];
    }
}
