<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\SaveWithBrands;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Brand;
use App\Models\Supplier;
use App\Support\ListingStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Supplier::class);

        $search = $request->string('search')->toString();

        return Inertia::render('admin/suppliers/index', [
            'suppliers' => Supplier::query()
                ->search($search)
                ->with('brands')
                ->orderBy('name')
                ->paginate($this->perPage($request))
                ->withQueryString()
                ->through(fn (Supplier $supplier) => (new SupplierResource($supplier))->resolve()),
            'filters' => ['search' => $search],
            'stats' => ListingStats::suppliers(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Supplier::class);

        return Inertia::render('admin/suppliers/form', [
            'supplier' => null,
            'brands' => $this->brandOptions(),
        ]);
    }

    public function store(SupplierRequest $request, SaveWithBrands $save): RedirectResponse
    {
        $supplier = $save->handle(new Supplier, [...$request->validated(), 'brand_ids' => $request->validated('brand_ids', [])])->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added.', ['name' => $supplier->name])]);

        return to_route('admin.suppliers.index');
    }

    public function edit(Supplier $supplier): Response
    {
        Gate::authorize('update', $supplier);

        return Inertia::render('admin/suppliers/form', [
            'supplier' => (new SupplierResource($supplier->load('brands')))->resolve(),
            'brands' => $this->brandOptions(),
        ]);
    }

    public function update(SupplierRequest $request, Supplier $supplier, SaveWithBrands $save): RedirectResponse
    {
        $save->handle($supplier, [...$request->validated(), 'brand_ids' => $request->validated('brand_ids', [])])->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was updated.', ['name' => $supplier->name])]);

        return to_route('admin.suppliers.index');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('delete', $supplier);

        $supplier->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed.', ['name' => $supplier->name])]);

        return to_route('admin.suppliers.index');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function brandOptions(): array
    {
        return Brand::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Brand $brand) => ['value' => (string) $brand->id, 'label' => $brand->name])
            ->values()
            ->all();
    }
}
