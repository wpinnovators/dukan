<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Home\HomeExpenseReport;
use App\Actions\Home\RecordHomeExpense;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Home\HomeCashRequest;
use App\Http\Requests\Home\HomeItemsRequest;
use App\Http\Resources\HomeExpenseResource;
use App\Models\HomeExpense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class HomeExpenseController extends Controller
{
    /**
     * Entries for a month (?month=2026-12), newest first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize(Permission::RecordHomeItems->value);

        return HomeExpenseResource::collection(
            static::forMonth($request)->with('items.product.unit', 'recorder')->get(),
        );
    }

    /**
     * Record items taken home (removes stock, valued at sale price).
     */
    public function storeItems(HomeItemsRequest $request, RecordHomeExpense $record): JsonResponse
    {
        $expense = $record->items(
            $request->string('requested_by')->toString(),
            $request->validated('items'),
            $request->user(),
            $request->input('expense_date'),
            $request->input('note'),
        );

        return (new HomeExpenseResource($expense))->response()->setStatusCode(201);
    }

    /**
     * Record cash taken for home (administrators).
     */
    public function storeCash(HomeCashRequest $request, RecordHomeExpense $record): JsonResponse
    {
        $expense = $record->cash(
            $request->string('requested_by')->toString(),
            (float) $request->input('amount'),
            $request->user(),
            $request->input('expense_date'),
            $request->input('note'),
        );

        return (new HomeExpenseResource($expense))->response()->setStatusCode(201);
    }

    public function show(HomeExpense $homeExpense): HomeExpenseResource
    {
        Gate::authorize(Permission::RecordHomeItems->value);

        return new HomeExpenseResource($homeExpense->load('items.product.unit', 'recorder'));
    }

    /**
     * Delete a mistaken entry; items return to stock (administrators).
     */
    public function destroy(Request $request, HomeExpense $homeExpense, RecordHomeExpense $record): Response
    {
        Gate::authorize(Permission::DeleteRecords->value);

        $record->delete($homeExpense, $request->user());

        return response()->noContent();
    }

    /**
     * Monthly totals against the allowance, weekly breakdown, per person and top items (administrators).
     */
    public function report(Request $request, HomeExpenseReport $report): JsonResponse
    {
        Gate::authorize(Permission::ViewFinancialReports->value);

        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        return response()->json($report->handle(CarbonImmutable::parse(($request->input('month') ?: now()->format('Y-m')).'-01')));
    }

    /**
     * @return Builder<HomeExpense>
     */
    public static function forMonth(Request $request): Builder
    {
        $month = CarbonImmutable::parse(($request->input('month') ?: now()->format('Y-m')).'-01');

        return HomeExpense::query()
            ->whereDate('expense_date', '>=', $month->startOfMonth()->toDateString())
            ->whereDate('expense_date', '<=', $month->endOfMonth()->toDateString())
            ->orderByDesc('expense_date')
            ->orderByDesc('id');
    }
}
