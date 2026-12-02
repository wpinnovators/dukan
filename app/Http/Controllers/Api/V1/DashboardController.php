<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reports\DashboardSummary;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Today's overview for the app's home screen (financial figures for administrators only).
     */
    public function __invoke(Request $request, DashboardSummary $summary): JsonResponse
    {
        return response()->json(['data' => $summary->handle($request->user())]);
    }
}
