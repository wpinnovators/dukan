<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\SaveWithBrands;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\BookerRequest;
use App\Http\Resources\BookerResource;
use App\Models\Booker;
use App\Models\Brand;
use App\Support\ListingStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookerController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Booker::class);

        $search = $request->string('search')->toString();

        return Inertia::render('admin/bookers/index', [
            'bookers' => Booker::query()
                ->search($search)
                ->with('brands')
                ->orderBy('name')
                ->paginate($this->perPage($request))
                ->withQueryString()
                ->through(fn (Booker $booker) => (new BookerResource($booker))->resolve()),
            'filters' => ['search' => $search],
            'stats' => ListingStats::bookers(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Booker::class);

        return Inertia::render('admin/bookers/form', [
            'booker' => null,
            'brands' => $this->brandOptions(),
        ]);
    }

    public function store(BookerRequest $request, SaveWithBrands $save): RedirectResponse
    {
        $booker = $save->handle(new Booker, [...$request->validated(), 'brand_ids' => $request->validated('brand_ids', [])])->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added.', ['name' => $booker->name])]);

        return to_route('admin.bookers.index');
    }

    public function edit(Booker $booker): Response
    {
        Gate::authorize('update', $booker);

        return Inertia::render('admin/bookers/form', [
            'booker' => (new BookerResource($booker->load('brands')))->resolve(),
            'brands' => $this->brandOptions(),
        ]);
    }

    public function update(BookerRequest $request, Booker $booker, SaveWithBrands $save): RedirectResponse
    {
        $save->handle($booker, [...$request->validated(), 'brand_ids' => $request->validated('brand_ids', [])])->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was updated.', ['name' => $booker->name])]);

        return to_route('admin.bookers.index');
    }

    public function destroy(Booker $booker): RedirectResponse
    {
        Gate::authorize('delete', $booker);

        $booker->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed.', ['name' => $booker->name])]);

        return to_route('admin.bookers.index');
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
