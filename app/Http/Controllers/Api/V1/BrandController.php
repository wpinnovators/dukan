<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BrandController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Brand::class);

        $brands = Brand::query()
            ->search($request->string('search')->toString())
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->withCount('products')
            ->with('bookers', 'suppliers')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return BrandResource::collection($brands);
    }

    public function store(BrandRequest $request): BrandResource
    {
        return new BrandResource(Brand::create($request->validated())->syncImagesFrom($request));
    }

    public function show(Brand $brand): BrandResource
    {
        Gate::authorize('view', $brand);

        return new BrandResource($brand->load('bookers', 'suppliers')->loadCount('products'));
    }

    public function update(BrandRequest $request, Brand $brand): BrandResource
    {
        $brand->update($request->validated());
        $brand->syncImagesFrom($request);

        return new BrandResource($brand);
    }

    /**
     * Brands with products cannot be deleted; deactivate them instead.
     */
    public function destroy(Brand $brand): Response
    {
        Gate::authorize('delete', $brand);

        abort_if($brand->products()->exists(), 409, __('This brand has products. Deactivate it instead.'));

        $brand->delete();

        return response()->noContent();
    }
}
