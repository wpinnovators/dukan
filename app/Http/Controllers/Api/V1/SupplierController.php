<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Catalog\SaveWithBrands;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Supplier::class);

        $suppliers = Supplier::query()
            ->search($request->string('search')->toString())
            ->when($request->filled('brand_id'), fn ($query) => $query->whereRelation('brands', 'brands.id', $request->integer('brand_id')))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->with('brands')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return SupplierResource::collection($suppliers);
    }

    public function store(SupplierRequest $request, SaveWithBrands $save): SupplierResource
    {
        return new SupplierResource($save->handle(new Supplier, $request->validated())->syncImagesFrom($request));
    }

    public function show(Supplier $supplier): SupplierResource
    {
        Gate::authorize('view', $supplier);

        return new SupplierResource($supplier->load('brands'));
    }

    public function update(SupplierRequest $request, Supplier $supplier, SaveWithBrands $save): SupplierResource
    {
        return new SupplierResource($save->handle($supplier, $request->validated())->syncImagesFrom($request));
    }

    public function destroy(Supplier $supplier): Response
    {
        Gate::authorize('delete', $supplier);

        $supplier->delete();

        return response()->noContent();
    }
}
