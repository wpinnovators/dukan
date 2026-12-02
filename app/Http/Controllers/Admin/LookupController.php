<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CategoryRequest;
use App\Http\Requests\Catalog\UnitRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\UnitResource;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Categories and units share one admin page.
 */
class LookupController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Category::class);

        return Inertia::render('admin/lookups/index', [
            'categories' => CategoryResource::collection(Category::query()->withCount('products')->orderBy('name')->get())->resolve(),
            'units' => UnitResource::collection(Unit::query()->withCount('products')->orderBy('name')->get())->resolve(),
        ]);
    }

    public function storeCategory(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return to_route('admin.lookups.index');
    }

    public function updateCategory(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category renamed to :name.', ['name' => $category->name])]);

        return to_route('admin.lookups.index');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $category->delete();

        return to_route('admin.lookups.index');
    }

    public function storeUnit(UnitRequest $request): RedirectResponse
    {
        Unit::create($request->validated());

        return to_route('admin.lookups.index');
    }

    public function updateUnit(UnitRequest $request, Unit $unit): RedirectResponse
    {
        $unit->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Unit renamed to :name.', ['name' => $unit->name])]);

        return to_route('admin.lookups.index');
    }

    public function destroyUnit(Unit $unit): RedirectResponse
    {
        Gate::authorize('delete', $unit);

        if ($unit->products()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This unit is used by products.')]);

            return back();
        }

        $unit->delete();

        return to_route('admin.lookups.index');
    }
}
