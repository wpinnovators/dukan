<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Purchasing\ReceiveDelivery;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\DeliveryRequest;
use App\Http\Resources\DeliveryResource;
use App\Models\Delivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DeliveryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return DeliveryResource::collection(
            static::filtered($request)->with('supplier', 'receiver')->paginate($request->integer('per_page', 25)),
        );
    }

    public function store(DeliveryRequest $request, ReceiveDelivery $receive): DeliveryResource
    {
        return new DeliveryResource($receive->handle($request->validated(), $request->user()));
    }

    public function show(Delivery $delivery): DeliveryResource
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return new DeliveryResource($delivery->load('supplier', 'receiver', 'items.product.unit'));
    }

    /**
     * @return Builder<Delivery>
     */
    public static function filtered(Request $request): Builder
    {
        return Delivery::query()
            ->when($request->filled('supplier_id'), fn (Builder $query) => $query->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->filled('purchase_order_id'), fn (Builder $query) => $query->where('purchase_order_id', $request->integer('purchase_order_id')))
            ->when($request->filled('from'), fn (Builder $query) => $query->whereDate('received_on', '>=', $request->date('from')))
            ->when($request->filled('to'), fn (Builder $query) => $query->whereDate('received_on', '<=', $request->date('to')))
            ->orderByDesc('received_on')
            ->orderByDesc('id');
    }
}
