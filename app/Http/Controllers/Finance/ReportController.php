<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        [$from, $until, $period] = Period::resolve($request->input('period', 'ytd'));
        $asOf = $request->input('as_of', today()->toDateString());

        return Inertia::render('Keuangan/Laporan', [
            'tab' => $request->input('tab', 'lr'),
            'period' => $period, 'from' => $from, 'until' => $until, 'asOf' => $asOf,
            'income' => $reports->incomeStatement($from, $until),
            'balance' => $reports->balanceSheet($asOf),
            'cashflow' => $reports->cashFlow($from, $until),
            'company' => config('atmaja.company'),
        ]);
    }
}
