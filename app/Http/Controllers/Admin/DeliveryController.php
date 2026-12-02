<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Purchasing\ReceiveDelivery;
use App\Enums\Permission;
use App\Http\Controllers\Api\V1\DeliveryController as ApiDeliveryController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\DeliveryRequest;
use App\Http\Resources\DeliveryResource;
use App\Models\Delivery;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Support\ListingStats;
use App\Support\ProductOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return Inertia::render('admin/purchasing/deliveries/index', [
            'deliveries' => ApiDeliveryController::filtered($request)
                ->with('supplier', 'receiver')
                ->paginate($this->perPage($request))
                ->withQueryString()
                ->through(fn (Delivery $delivery) => (new DeliveryResource($delivery))->resolve()),
            'stats' => ListingStats::deliveries(),
        ]);
    }

    /**
     * Receive-stock form. With ?purchase_order_id, items are pre-filled with what is still outstanding.
     */
    public function create(Request $request): Response
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        $order = $request->filled('purchase_order_id')
            ? PurchaseOrder::with('items', 'booker')->find($request->integer('purchase_order_id'))
            : null;

        return Inertia::render('admin/purchasing/deliveries/form', [
            'order' => $order ? ['id' => $order->id, 'booker' => $order->booker->name] : null,
            'prefill' => $order
                ? $order->items
                    ->filter(fn (PurchaseOrderItem $item) => $item->received_units < $item->quantity_units)
                    ->map(fn (PurchaseOrderItem $item) => [
                        'product_id' => $item->product_id,
                        'quantity_units' => $item->quantity_units - $item->received_units,
                        'unit_cost' => $item->unit_cost,
                    ])->values()->all()
                : [],
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                ->map(fn (Supplier $supplier) => ['value' => (string) $supplier->id, 'label' => $supplier->name])->all(),
            'products' => ProductOptions::all(),
        ]);
    }

    public function store(DeliveryRequest $request, ReceiveDelivery $receive): RedirectResponse
    {
        $delivery = $receive->handle($request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock received. Delivery total Rs :total.', ['total' => number_format((float) $delivery->total)])]);

        return to_route('admin.deliveries.show', $delivery);
    }

    public function show(Delivery $delivery): Response
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return Inertia::render('admin/purchasing/deliveries/show', [
            'delivery' => (new DeliveryResource($delivery->load('supplier', 'receiver', 'items.product.unit')))->resolve(),
        ]);
    }
}
