<?php

namespace App\Http\Controllers\Api\V1;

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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class KhataAccountController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', KhataAccount::class);

        $accounts = KhataAccount::query()
            ->withBalance()
            ->search($request->string('search')->toString())
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('first_name')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 25));

        return KhataAccountResource::collection($accounts);
    }

    public function store(KhataAccountRequest $request): JsonResponse
    {
        $account = KhataAccount::create($request->validated())->syncImagesFrom($request);

        return (new KhataAccountResource(KhataAccount::query()->withBalance()->findOrFail($account->id)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $khataAccount): KhataAccountResource
    {
        $account = KhataAccount::query()->withBalance()->findOrFail($khataAccount);

        Gate::authorize('view', $account);

        return new KhataAccountResource($account);
    }

    public function update(KhataAccountRequest $request, KhataAccount $khataAccount): KhataAccountResource
    {
        $khataAccount->update($request->validated());
        $khataAccount->syncImagesFrom($request);

        return new KhataAccountResource(KhataAccount::query()->withBalance()->findOrFail($khataAccount->id));
    }

    public function destroy(KhataAccount $khataAccount): Response
    {
        Gate::authorize('delete', $khataAccount);

        abort_if($khataAccount->entries()->exists(), 409, __('This account has entries. Deactivate it instead.'));

        $khataAccount->delete();

        return response()->noContent();
    }

    /**
     * The account's credit and payment history, newest first.
     */
    public function entries(Request $request, KhataAccount $khataAccount): AnonymousResourceCollection
    {
        Gate::authorize('view', $khataAccount);

        return KhataEntryResource::collection(
            $khataAccount->entries()->with('user')->orderByDesc('entry_date')->orderByDesc('id')->paginate($request->integer('per_page', 50)),
        )->additional(['balance' => round($khataAccount->outstandingBalance(), 2)]);
    }

    /**
     * Record credit (udhaar) or a payment. Over-limit credit is saved with a warning.
     */
    public function storeEntry(KhataEntryRequest $request, KhataAccount $khataAccount, RecordKhataEntry $record): JsonResponse
    {
        $result = $record->handle(
            $khataAccount,
            KhataEntryType::from($request->string('type')->toString()),
            (float) $request->input('amount'),
            $request->user(),
            $request->filled('payment_method') ? PaymentMethod::from($request->string('payment_method')->toString()) : null,
            $request->input('note'),
            $request->input('entry_date'),
        );

        return (new KhataEntryResource($result['entry']))
            ->additional(['balance' => $result['balance'], 'limit_warning' => $result['limit_warning']])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Remove a mistaken entry (administrators).
     */
    public function destroyEntry(KhataEntry $khataEntry): Response
    {
        Gate::authorize(Permission::DeleteRecords->value);

        $khataEntry->delete();

        return response()->noContent();
    }

    /**
     * Customers paying in the next 7 days, and those who missed their payment date.
     */
    public function due(KhataDueList $dueList): JsonResponse
    {
        Gate::authorize('viewAny', KhataAccount::class);

        $lists = $dueList->handle(now());

        return response()->json([
            'due_soon' => KhataAccountResource::collection($lists['due_soon']),
            'overdue' => KhataAccountResource::collection($lists['overdue']),
        ]);
    }
}
