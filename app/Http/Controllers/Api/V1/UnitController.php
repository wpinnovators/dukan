<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\UnitRequest;
use App\Http\Resources\UnitResource;
use App\Models\Unit;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UnitController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Unit::class);

        return UnitResource::collection(Unit::query()->withCount('products')->orderBy('name')->get());
    }

    public function store(UnitRequest $request): UnitResource
    {
        return new UnitResource(Unit::create($request->validated()));
    }

    public function update(UnitRequest $request, Unit $unit): UnitResource
    {
        $unit->update($request->validated());

        return new UnitResource($unit);
    }

    public function destroy(Unit $unit): Response
    {
        Gate::authorize('delete', $unit);

        abort_if($unit->products()->exists(), 409, __('This unit is used by products.'));

        $unit->delete();

        return response()->noContent();
    }
}
