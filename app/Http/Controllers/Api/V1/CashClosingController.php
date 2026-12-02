<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Cash\CashClosingCalculator;
use App\Actions\Cash\CashReport;
use App\Actions\Cash\SubmitCashClosing;
use App\Enums\CashClosingStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cash\CashClosingRequest;
use App\Http\Resources\CashClosingResource;
use App\Models\CashClosing;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CashClosingController extends Controller
{
    /**
     * Closings for a month (?month=2026-12), newest first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize(Permission::SubmitCash->value);

        return CashClosingResource::collection(
            static::forMonth($request)->with('submitter', 'finalizer')->get(),
        );
    }

    /**
     * What the app needs before counting: notes to count, opening float, khata cash received,
     * and the existing count for that day if any.
     */
    public function preview(Request $request, CashClosingCalculator $calculator): JsonResponse
    {
        Gate::authorize(Permission::SubmitCash->value);

        $request->validate(['date' => ['nullable', 'date']]);
        $date = CarbonImmutable::parse($request->input('date', now()->toDateString()));
        $existing = CashClosing::query()->whereDate('closing_date', $date->toDateString())->with('denominations')->first();

        return response()->json([
            'date' => $date->toDateString(),
            'denominations' => Setting::denominations(),
            'opening_float' => $calculator->openingFloat($date),
            'khata_cash_received' => $calculator->khataCashReceived($date),
            'existing' => $existing ? new CashClosingResource($existing) : null,
        ]);
    }

    /**
     * Submit (or correct) a day's count.
     */
    public function store(CashClosingRequest $request, SubmitCashClosing $submit): JsonResponse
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

        return (new CashClosingResource($closing))->response()->setStatusCode($closing->wasRecentlyCreated ? 201 : 200);
    }

    public function show(CashClosing $cashClosing): CashClosingResource
    {
        Gate::authorize(Permission::SubmitCash->value);

        return new CashClosingResource($cashClosing->load('denominations', 'submitter', 'finalizer'));
    }

    /**
     * Lock a day's figures after checking them (administrators).
     */
    public function finalize(Request $request, CashClosing $cashClosing): CashClosingResource
    {
        Gate::authorize(Permission::FinalizeCash->value);

        $cashClosing->forceFill([
            'status' => CashClosingStatus::Finalized,
            'finalized_by' => $request->user()->id,
            'finalized_at' => now(),
        ])->save();

        return new CashClosingResource($cashClosing->load('denominations', 'submitter', 'finalizer'));
    }

    /**
     * Sales and savings totals for a date range (administrators).
     */
    public function report(Request $request, CashReport $report): JsonResponse
    {
        Gate::authorize(Permission::ViewFinancialReports->value);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return response()->json($report->handle(
            CarbonImmutable::parse($request->input('from', now()->startOfMonth()->toDateString())),
            CarbonImmutable::parse($request->input('to', now()->toDateString())),
        ));
    }

    /**
     * @return Builder<CashClosing>
     */
    public static function forMonth(Request $request): Builder
    {
        $month = CarbonImmutable::parse(($request->input('month') ?: now()->format('Y-m')).'-01');

        return CashClosing::query()
            ->whereDate('closing_date', '>=', $month->startOfMonth()->toDateString())
            ->whereDate('closing_date', '<=', $month->endOfMonth()->toDateString())
            ->orderByDesc('closing_date');
    }
}
