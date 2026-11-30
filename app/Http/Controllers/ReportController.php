<?php

namespace App\Http\Controllers;

use App\Domain\Report\InventoryReport;
use App\Domain\Report\ReportGeneratorInterface;
use App\Domain\Report\SalesSummaryReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** @var array<string, class-string<ReportGeneratorInterface>> */
    private const REPORTS = [
        'sales' => SalesSummaryReport::class,
        'inventory' => InventoryReport::class,
    ];

    public function show(Request $request, string $report): View
    {
        Gate::authorize('view-reports');
        abort_unless(isset(self::REPORTS[$report]), 404);

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($data['from'] ?? today()->subDays(6));
        $to = Carbon::parse($data['to'] ?? today());

        /** @var ReportGeneratorInterface $generator  — the page only knows the interface */
        $generator = app(self::REPORTS[$report]);

        return view('reports.show', [
            'key' => $report,
            'report' => $generator->generate($from, $to),
        ]);
    }
}
