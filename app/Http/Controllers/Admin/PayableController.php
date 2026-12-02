<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Purchasing\RecordBrandLedgerEntry;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\BrandLedgerRequest;
use App\Http\Resources\BrandLedgerEntryResource;
use App\Models\Brand;
use App\Models\BrandLedgerEntry;
use App\Support\ListingStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PayableController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::ManagePayables->value);

        $brands = Brand::query()->withBalance()->whereHas('ledgerEntries')->orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/purchasing/payables/index', [
            'brands' => $brands->map(fn (Brand $brand) => [
                'id' => $brand->id,
                'name' => $brand->name,
                'balance' => round((float) $brand->balance, 2),
            ])->all(),
            'total' => round($brands->sum(fn (Brand $brand) => (float) $brand->balance), 2),
            'stats' => ListingStats::payables(),
        ]);
    }

    public function show(Request $request, Brand $brand): Response
    {
        Gate::authorize(Permission::ManagePayables->value);

        return Inertia::render('admin/purchasing/payables/show', [
            'brand' => ['id' => $brand->id, 'name' => $brand->name],
            'balance' => round($brand->outstandingBalance(), 2),
            'entries' => $brand->ledgerEntries()->with('user')->orderByDesc('entry_date')->orderByDesc('id')->paginate($this->perPage($request, 50))
                ->through(fn (BrandLedgerEntry $entry) => (new BrandLedgerEntryResource($entry))->resolve()),
            'methods' => collect(PaymentMethod::cases())->map(fn (PaymentMethod $method) => ['value' => $method->value, 'label' => $method->label()])->all(),
        ]);
    }

    public function store(BrandLedgerRequest $request, Brand $brand, RecordBrandLedgerEntry $record): RedirectResponse
    {
        $record->handle(
            $brand,
            LedgerEntryType::from($request->string('type')->toString()),
            (float) $request->input('amount'),
            $request->user(),
            $request->filled('method') ? PaymentMethod::from($request->string('method')->toString()) : null,
            $request->input('entry_date'),
            $request->input('note'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved. :brand balance is now Rs :balance.', [
            'brand' => $brand->name,
            'balance' => number_format($brand->outstandingBalance()),
        ])]);

        return back();
    }
}
