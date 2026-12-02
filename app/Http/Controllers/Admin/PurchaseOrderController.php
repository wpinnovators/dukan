<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Purchasing\SavePurchaseOrder;
use App\Actions\Reports\BookerReorderReport;
use App\Enums\Permission;
use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Api\V1\PurchaseOrderController as ApiPurchaseOrderController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\PurchaseOrderRequest;
use App\Http\Resources\DeliveryResource;
use App\Http\Resources\PurchaseOrderResource;
use App\Models\Booker;
use App\Models\PurchaseOrder;
use App\Support\ListingStats;
use App\Support\ProductOptions;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return Inertia::render('admin/purchasing/orders/index', [
            'orders' => ApiPurchaseOrderController::filtered($request)
                ->with('booker', 'items')
                ->paginate($this->perPage($request))
                ->withQueryString()
                ->through(fn (PurchaseOrder $order) => (new PurchaseOrderResource($order))->resolve()),
            'filters' => ['status' => $request->string('status')->toString()],
            'stats' => ListingStats::purchaseOrders(),
        ]);
    }

    /**
     * New order form. With ?booker_id, items are pre-filled from the reorder suggestion.
     */
    public function create(Request $request, BookerReorderReport $report): Response
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        $items = [];

        if ($request->filled('booker_id')) {
            $group = $report->handle(CarbonImmutable::today(), $request->integer('booker_id'))[0] ?? null;
            $items = collect((array) ($group['items'] ?? []))->map(fn (array $item) => [
                'product_id' => $item['product']->id,
                'quantity_units' => $item['suggested_units'],
                'unit_cost' => (string) $item['unit_cost'],
            ])->all();
        }

        return Inertia::render('admin/purchasing/orders/form', [
            'order' => null,
            'prefill' => ['booker_id' => $request->string('booker_id')->toString(), 'items' => $items],
            ...$this->formOptions(),
        ]);
    }

    public function store(PurchaseOrderRequest $request, SavePurchaseOrder $save): RedirectResponse
    {
        $order = $save->handle(new PurchaseOrder, $request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order #:id placed with :booker.', ['id' => $order->id, 'booker' => $order->booker->name])]);

        return to_route('admin.purchase-orders.show', $order);
    }

    public function show(PurchaseOrder $purchaseOrder): Response
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        return Inertia::render('admin/purchasing/orders/show', [
            'order' => (new PurchaseOrderResource($purchaseOrder->load('booker', 'items.product.unit', 'creator')))->resolve(),
            'deliveries' => DeliveryResource::collection($purchaseOrder->deliveries()->with('supplier')->latest('received_on')->get())->resolve(),
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder): Response
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        abort_unless($purchaseOrder->status === PurchaseOrderStatus::Ordered, 409, __('Only orders with nothing received can be changed.'));

        return Inertia::render('admin/purchasing/orders/form', [
            'order' => (new PurchaseOrderResource($purchaseOrder->load('items')))->resolve(),
            'prefill' => null,
            ...$this->formOptions(),
        ]);
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder, SavePurchaseOrder $save): RedirectResponse
    {
        abort_unless($purchaseOrder->isOpen(), 409);

        $save->handle($purchaseOrder, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order #:id updated.', ['id' => $purchaseOrder->id])]);

        return to_route('admin.purchase-orders.show', $purchaseOrder);
    }

    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        Gate::authorize(Permission::ManagePurchasing->value);

        abort_unless($purchaseOrder->status === PurchaseOrderStatus::Ordered, 409);

        $purchaseOrder->update(['status' => PurchaseOrderStatus::Cancelled]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order #:id cancelled.', ['id' => $purchaseOrder->id])]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'bookers' => Booker::query()->where('is_active', true)->with('brands:id')->orderBy('name')->get()
                ->map(fn (Booker $booker) => [
                    'value' => (string) $booker->id,
                    'label' => $booker->name,
                    'brand_ids' => $booker->brands->pluck('id')->all(),
                ])->all(),
            'products' => ProductOptions::all(),
        ];
    }
}
