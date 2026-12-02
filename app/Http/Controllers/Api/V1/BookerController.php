<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Catalog\SaveWithBrands;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\BookerRequest;
use App\Http\Resources\BookerResource;
use App\Models\Booker;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BookerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Booker::class);

        $bookers = Booker::query()
            ->search($request->string('search')->toString())
            ->when($request->filled('brand_id'), fn ($query) => $query->whereRelation('brands', 'brands.id', $request->integer('brand_id')))
            ->when($request->filled('visiting_on'), fn ($query) => $query->visitingOn($request->integer('visiting_on')))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->with('brands')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return BookerResource::collection($bookers);
    }

    public function store(BookerRequest $request, SaveWithBrands $save): BookerResource
    {
        return new BookerResource($save->handle(new Booker, $request->validated())->syncImagesFrom($request));
    }

    public function show(Booker $booker): BookerResource
    {
        Gate::authorize('view', $booker);

        return new BookerResource($booker->load('brands'));
    }

    public function update(BookerRequest $request, Booker $booker, SaveWithBrands $save): BookerResource
    {
        return new BookerResource($save->handle($booker, $request->validated())->syncImagesFrom($request));
    }

    public function destroy(Booker $booker): Response
    {
        Gate::authorize('delete', $booker);

        $booker->delete();

        return response()->noContent();
    }
}
