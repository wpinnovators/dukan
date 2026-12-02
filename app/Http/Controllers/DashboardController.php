<?php

namespace App\Http\Controllers;

use App\Actions\Reports\DashboardSummary;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardSummary $summary): Response
    {
        return Inertia::render('dashboard', [
            'summary' => $summary->handle($request->user()),
        ]);
    }
}
