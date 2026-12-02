<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Purchasing\SavePurchaseOrder;
use App\Enums\Permission;
use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\PurchaseOrderRequest;
use App\Http\Resources\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return PurchaseOrderResource::collection(
            static::filtered($request)->with('booker', 'items')->paginate($request->integer('per_page', 25)),
        );
    }

    public function store(PurchaseOrderRequest $request, SavePurchaseOrder $save): PurchaseOrderResource
    {
        return new PurchaseOrderResource($save->handle(new PurchaseOrder, $request->validated(), $request->user()));
    }

    public function show(PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return new PurchaseOrderResource($purchaseOrder->load('booker', 'items.product.unit'));
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder, SavePurchaseOrder $save): PurchaseOrderResource
    {
        abort_unless($purchaseOrder->isOpen(), 409, __('Only open orders can be changed.'));

        return new PurchaseOrderResource($save->handle($purchaseOrder, $request->validated()));
    }

    public function cancel(PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        abort_unless($purchaseOrder->status === PurchaseOrderStatus::Ordered, 409, __('Only orders with nothing received can be cancelled.'));

        $purchaseOrder->update(['status' => PurchaseOrderStatus::Cancelled]);

        return new PurchaseOrderResource($purchaseOrder->load('booker', 'items'));
    }

    /**
     * @return Builder<PurchaseOrder>
     */
    public static function filtered(Request $request): Builder
    {
        return PurchaseOrder::query()
            ->when($request->filled('status'), fn (Builder $query) => $request->string('status')->toString() === 'open'
                ? $query->whereIn('status', PurchaseOrderStatus::open())
                : $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('booker_id'), fn (Builder $query) => $query->where('booker_id', $request->integer('booker_id')))
            ->orderByDesc('order_date')
            ->orderByDesc('id');
    }
}
