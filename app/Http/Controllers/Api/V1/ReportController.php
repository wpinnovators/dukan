<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reports\BookerReorderReport;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookerResource;
use App\Http\Resources\ProductResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    /**
     * What to order at today's (or a given day's) booker visits.
     */
    public function reorder(Request $request, BookerReorderReport $report): JsonResponse
    {
        Gate::authorize(Permission::ViewStockReports->value);

        $request->validate([
            'date' => ['nullable', 'date'],
            'booker_id' => ['nullable', 'integer', 'exists:bookers,id'],
        ]);

        $date = CarbonImmutable::parse($request->input('date', now()->toDateString()));

        return response()->json([
            'date' => $date->toDateString(),
            'weekday' => $date->englishDayOfWeek,
            'data' => static::presentReorder($report->handle($date, $request->integer('booker_id') ?: null)),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $report
     * @return array<int, array<string, mixed>>
     */
    public static function presentReorder(array $report): array
    {
        return array_map(fn (array $group) => [
            'booker' => (new BookerResource($group['booker']))->resolve(),
            'next_visit_in_days' => $group['next_visit_in_days'],
            'estimated_total' => $group['estimated_total'],
            'items' => array_map(fn (array $item) => [
                ...$item,
                'product' => (new ProductResource($item['product']))->resolve(),
            ], $group['items']),
        ], $report);
    }
}
