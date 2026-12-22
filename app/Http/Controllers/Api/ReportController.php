<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

/** GET /api/reports/summary — ringkasan data katalog & sinkronisasi (JSON). */
class ReportController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        return response()->json(['data' => $reports->summary($request->query('from'), $request->query('to'))]);
    }
}
