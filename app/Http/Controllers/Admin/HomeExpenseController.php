<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Home\HomeExpenseReport;
use App\Actions\Home\RecordHomeExpense;
use App\Enums\Permission;
use App\Http\Controllers\Api\V1\HomeExpenseController as ApiHomeExpenseController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Home\HomeCashRequest;
use App\Http\Requests\Home\HomeItemsRequest;
use App\Http\Resources\HomeExpenseResource;
use App\Models\HomeExpense;
use App\Support\ProductOptions;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HomeExpenseController extends Controller
{
    public function index(Request $request, HomeExpenseReport $report): Response
    {
        Gate::authorize(Permission::RecordHomeItems->value);

        $month = CarbonImmutable::parse(($request->input('month') ?: now()->format('Y-m')).'-01');

        return Inertia::render('admin/home/index', [
            'month' => $month->format('Y-m'),
            'expenses' => HomeExpenseResource::collection(
                ApiHomeExpenseController::forMonth($request)->with('items.product.unit', 'recorder')->get(),
            )->resolve(),
            'report' => $request->user()->can(Permission::ViewFinancialReports->value) ? $report->handle($month) : null,
            'people' => HomeExpense::query()->distinct()->orderBy('requested_by')->pluck('requested_by')->all(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::RecordHomeItems->value);

        return Inertia::render('admin/home/form', [
            'products' => ProductOptions::all(),
            'people' => HomeExpense::query()->distinct()->orderBy('requested_by')->pluck('requested_by')->all(),
        ]);
    }

    public function storeItems(HomeItemsRequest $request, RecordHomeExpense $record): RedirectResponse
    {
        $expense = $record->items(
            $request->string('requested_by')->toString(),
            $request->validated('items'),
            $request->user(),
            $request->input('expense_date'),
            $request->input('note'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Home items worth Rs :total recorded.', ['total' => number_format((float) $expense->total)])]);

        return to_route('admin.home.index', ['month' => $expense->expense_date->format('Y-m')]);
    }

    public function storeCash(HomeCashRequest $request, RecordHomeExpense $record): RedirectResponse
    {
        $expense = $record->cash(
            $request->string('requested_by')->toString(),
            (float) $request->input('amount'),
            $request->user(),
            $request->input('expense_date'),
            $request->input('note'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Cash withdrawal of Rs :total recorded.', ['total' => number_format((float) $expense->total)])]);

        return back();
    }

    public function destroy(Request $request, HomeExpense $homeExpense, RecordHomeExpense $record): RedirectResponse
    {
        Gate::authorize(Permission::DeleteRecords->value);

        $record->delete($homeExpense, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry removed. Items were returned to stock.')]);

        return back();
    }
}
