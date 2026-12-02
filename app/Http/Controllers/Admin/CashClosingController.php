<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Cash\CashClosingCalculator;
use App\Actions\Cash\CashReport;
use App\Actions\Cash\SubmitCashClosing;
use App\Enums\CashClosingStatus;
use App\Enums\Permission;
use App\Http\Controllers\Api\V1\CashClosingController as ApiCashClosingController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cash\CashClosingRequest;
use App\Http\Resources\CashClosingResource;
use App\Models\CashClosing;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CashClosingController extends Controller
{
    public function index(Request $request, CashReport $report): Response
    {
        Gate::authorize(Permission::SubmitCash->value);

        $month = CarbonImmutable::parse(($request->input('month') ?: now()->format('Y-m')).'-01');

        return Inertia::render('admin/cash/index', [
            'month' => $month->format('Y-m'),
            'closings' => CashClosingResource::collection(
                ApiCashClosingController::forMonth($request)->with('submitter', 'finalizer')->get(),
            )->resolve(),
            'summary' => $request->user()->can(Permission::ViewFinancialReports->value)
                ? $report->handle($month->startOfMonth(), $month->endOfMonth()->min(now()))
                : null,
        ]);
    }

    /**
     * Count form for a day (today by default), pre-filled with that day's existing count.
     */
    public function create(Request $request, CashClosingCalculator $calculator): Response
    {
        Gate::authorize(Permission::SubmitCash->value);

        $request->validate(['date' => ['nullable', 'date', 'before_or_equal:today']]);
        $date = CarbonImmutable::parse($request->input('date', now()->toDateString()));
        $existing = CashClosing::query()->whereDate('closing_date', $date->toDateString())->with('denominations')->first();

        return Inertia::render('admin/cash/form', [
            'date' => $date->toDateString(),
            'denominations' => Setting::denominations(),
            'openingFloat' => $calculator->openingFloat($date),
            'khataCashReceived' => $calculator->khataCashReceived($date),
            'existing' => $existing ? (new CashClosingResource($existing))->resolve() : null,
        ]);
    }

    public function store(CashClosingRequest $request, SubmitCashClosing $submit): RedirectResponse
    {
        $closing = $submit->handle(
            $request->string('closing_date')->toString(),
            $request->counts(),
            (float) $request->input('coins_amount', 0),
            (float) $request->input('kept_in_shop', 0),
            $request->user(),
            $request->input('note'),
            $request->user()->can(Permission::FinalizeCash->value),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Cash for :date saved. Sales: Rs :sales.', [
            'date' => $closing->closing_date->format('d M'),
            'sales' => number_format((float) $closing->gross_sales),
        ])]);

        return to_route('admin.cash.index', ['month' => $closing->closing_date->format('Y-m')]);
    }

    public function finalize(Request $request, CashClosing $cashClosing): RedirectResponse
    {
        Gate::authorize(Permission::FinalizeCash->value);

        $cashClosing->forceFill([
            'status' => CashClosingStatus::Finalized,
            'finalized_by' => $request->user()->id,
            'finalized_at' => now(),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':date finalized.', ['date' => $cashClosing->closing_date->format('d M Y')])]);

        return back();
    }
}
