<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Purchasing\RecordBrandLedgerEntry;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\BrandLedgerRequest;
use App\Http\Resources\BrandLedgerEntryResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PayableController extends Controller
{
    /**
     * What the shop owes each brand.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize(Permission::ManagePayables->value);

        $brands = Brand::query()
            ->withBalance()
            ->when(! $request->boolean('include_settled'), fn ($query) => $query->whereHas('ledgerEntries'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'data' => $brands->map(fn (Brand $brand) => [
                'brand_id' => $brand->id,
                'brand_name' => $brand->name,
                'balance' => round((float) $brand->balance, 2),
            ]),
            'total_outstanding' => round($brands->sum(fn (Brand $brand) => (float) $brand->balance), 2),
        ]);
    }

    /**
     * One brand's bills, payments and adjustments, newest first.
     */
    public function ledger(Request $request, Brand $brand): AnonymousResourceCollection
    {
        Gate::authorize(Permission::ManagePayables->value);

        return BrandLedgerEntryResource::collection(
            $brand->ledgerEntries()->with('user')->orderByDesc('entry_date')->orderByDesc('id')->paginate($request->integer('per_page', 50)),
        )->additional(['balance' => round($brand->outstandingBalance(), 2)]);
    }

    public function store(BrandLedgerRequest $request, Brand $brand, RecordBrandLedgerEntry $record): JsonResponse
    {
        $entry = $record->handle(
            $brand,
            LedgerEntryType::from($request->string('type')->toString()),
            (float) $request->input('amount'),
            $request->user(),
            $request->filled('method') ? PaymentMethod::from($request->string('method')->toString()) : null,
            $request->input('entry_date'),
            $request->input('note'),
        );

        return (new BrandLedgerEntryResource($entry))
            ->additional(['balance' => round($brand->outstandingBalance(), 2)])
            ->response()
            ->setStatusCode(201);
    }
}
