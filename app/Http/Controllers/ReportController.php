<?php

namespace App\Http\Controllers;

use App\Services\ReportGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReportGenerator $generator): View
    {
        [$month, $year] = $this->requestedPeriod($request);

        $report = $generator->preview($request->user()->id, $month, $year);
        $reports = $request->user()->reports()->orderByDesc('year')->orderByDesc('month')->limit(12)->get();

        return view('reports.index', compact('report', 'reports'));
    }

    public function download(Request $request, ReportGenerator $generator)
    {
        [$month, $year] = $this->requestedPeriod($request);

        $report = $generator->preview($request->user()->id, $month, $year);
        $transactions = $request->user()->transactions()
            ->with('category')
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        return Pdf::loadView('reports.pdf', compact('report', 'transactions'))
            ->setPaper('a4')
            ->download(sprintf('rapport-%04d-%02d.pdf', $year, $month));
    }

    public function generate(Request $request, ReportGenerator $generator): RedirectResponse
    {
        [$month, $year] = $this->requestedPeriod($request);
        $generator->generate($request->user()->id, $month, $year);

        return redirect()->route('reports.index', compact('month', 'year'))
            ->with('status', 'Rapport enregistré dans les archives.');
    }

    private function requestedPeriod(Request $request): array
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        abort_if($month < 1 || $month > 12 || $year < 2000 || $year > 2100, 404);

        return [$month, $year];
    }
}