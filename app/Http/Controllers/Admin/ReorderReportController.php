<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reports\BookerReorderReport;
use App\Enums\Permission;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReorderReportController extends Controller
{
    public function __invoke(Request $request, BookerReorderReport $report): Response
    {
        Gate::authorize(Permission::ViewStockReports->value);

        $request->validate(['date' => ['nullable', 'date']]);

        $date = CarbonImmutable::parse($request->input('date', now()->toDateString()));

        return Inertia::render('admin/reports/reorder', [
            'date' => $date->toDateString(),
            'weekday' => $date->englishDayOfWeek,
            'groups' => ReportController::presentReorder($report->handle($date)),
        ]);
    }
}
