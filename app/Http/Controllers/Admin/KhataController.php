<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Khata\KhataDueList;
use App\Actions\Khata\RecordKhataEntry;
use App\Enums\KhataEntryType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Khata\KhataAccountRequest;
use App\Http\Requests\Khata\KhataEntryRequest;
use App\Http\Resources\KhataAccountResource;
use App\Http\Resources\KhataEntryResource;
use App\Models\KhataAccount;
use App\Models\KhataEntry;
use App\Support\ListingStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class KhataController extends Controller
{
    public function index(Request $request, KhataDueList $dueList): Response
    {
        Gate::authorize('viewAny', KhataAccount::class);

        $search = $request->string('search')->toString();
        $lists = $dueList->handle(now());

        return Inertia::render('admin/khata/index', [
            'accounts' => KhataAccount::query()
                ->withBalance()
                ->search($search)
                ->orderBy('first_name')
                ->orderBy('id')
                ->paginate($this->perPage($request))
                ->withQueryString()
                ->through(fn (KhataAccount $account) => (new KhataAccountResource($account))->resolve()),
            'filters' => ['search' => $search],
            'stats' => ListingStats::khata($lists['due_soon']->count(), $lists['overdue']->count()),
            'dueSoon' => KhataAccountResource::collection($lists['due_soon'])->resolve(),
            'overdue' => KhataAccountResource::collection($lists['overdue'])->resolve(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', KhataAccount::class);

        return Inertia::render('admin/khata/form', ['account' => null]);
    }

    public function store(KhataAccountRequest $request): RedirectResponse
    {
        $account = KhataAccount::create($request->validated())->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Khata opened for :name.', ['name' => $account->full_name])]);

        return to_route('admin.khata.show', $account);
    }

    public function show(Request $request, int $khataAccount): Response
    {
        $account = KhataAccount::query()->withBalance()->findOrFail($khataAccount);

        Gate::authorize('view', $account);

        return Inertia::render('admin/khata/show', [
            'account' => (new KhataAccountResource($account))->resolve(),
            'entries' => $account->entries()->with('user')->orderByDesc('entry_date')->orderByDesc('id')->paginate($this->perPage($request, 50))
                ->through(fn (KhataEntry $entry) => (new KhataEntryResource($entry))->resolve()),
            'methods' => collect(PaymentMethod::cases())->map(fn (PaymentMethod $method) => ['value' => $method->value, 'label' => $method->label()])->all(),
        ]);
    }

    public function edit(KhataAccount $khataAccount): Response
    {
        Gate::authorize('update', $khataAccount);

        return Inertia::render('admin/khata/form', ['account' => (new KhataAccountResource($khataAccount))->resolve()]);
    }

    public function update(KhataAccountRequest $request, KhataAccount $khataAccount): RedirectResponse
    {
        $khataAccount->update($request->validated());
        $khataAccount->syncImagesFrom($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name updated.', ['name' => $khataAccount->full_name])]);

        return to_route('admin.khata.show', $khataAccount);
    }

    public function destroy(KhataAccount $khataAccount): RedirectResponse
    {
        Gate::authorize('delete', $khataAccount);

        if ($khataAccount->entries()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This account has entries. Deactivate it instead.')]);

            return back();
        }

        $khataAccount->delete();

        return to_route('admin.khata.index');
    }

    public function storeEntry(KhataEntryRequest $request, KhataAccount $khataAccount, RecordKhataEntry $record): RedirectResponse
    {
        $type = KhataEntryType::from($request->string('type')->toString());

        $result = $record->handle(
            $khataAccount,
            $type,
            (float) $request->input('amount'),
            $request->user(),
            $request->filled('payment_method') ? PaymentMethod::from($request->string('payment_method')->toString()) : null,
            $request->input('note'),
            $request->input('entry_date'),
        );

        Inertia::flash('toast', $result['limit_warning']
            ? ['type' => 'warning', 'message' => $result['limit_warning']]
            : ['type' => 'success', 'message' => __(':type saved. Balance: Rs :balance.', [
                'type' => $type->label(),
                'balance' => number_format($result['balance']),
            ])]);

        return back();
    }

    public function destroyEntry(KhataEntry $khataEntry): RedirectResponse
    {
        Gate::authorize(Permission::DeleteRecords->value);

        $khataEntry->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry removed.')]);

        return back();
    }
}
