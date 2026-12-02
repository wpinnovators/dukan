<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use App\Support\ListingStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Brand::class);

        $search = $request->string('search')->toString();

        return Inertia::render('admin/brands/index', [
            'brands' => Brand::query()
                ->search($search)
                ->withCount('products')
                ->with('bookers', 'suppliers')
                ->orderBy('name')
                ->paginate($this->perPage($request))
                ->withQueryString()
                ->through(fn (Brand $brand) => (new BrandResource($brand))->resolve()),
            'filters' => ['search' => $search],
            'stats' => ListingStats::brands(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Brand::class);

        return Inertia::render('admin/brands/form', ['brand' => null]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $brand = Brand::create($request->validated())->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added.', ['name' => $brand->name])]);

        return to_route('admin.brands.index');
    }

    public function edit(Brand $brand): Response
    {
        Gate::authorize('update', $brand);

        return Inertia::render('admin/brands/form', ['brand' => (new BrandResource($brand))->resolve()]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $brand->update($request->validated());
        $brand->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was updated.', ['name' => $brand->name])]);

        return to_route('admin.brands.index');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        Gate::authorize('delete', $brand);

        if ($brand->products()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This brand has products. Deactivate it instead.')]);

            return back();
        }

        $brand->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed.', ['name' => $brand->name])]);

        return to_route('admin.brands.index');
    }
}
