<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportService $reports): View
    {
        $filters = $request->filters();
        $report = $reports->generate($filters['type'], $filters['from'], $filters['to']);

        return view('admin.reports.index', [
            'report' => $report,
            'types' => ReportService::TYPES,
            'type' => $filters['type'],
            'from' => $filters['from']->toDateString(),
            'to' => $filters['to']->toDateString(),
        ]);
    }

    public function exportPdf(ReportFilterRequest $request, ReportService $reports): Response
    {
        $filters = $request->filters();
        $report = $reports->generate($filters['type'], $filters['from'], $filters['to']);

        $filename = sprintf(
            'barbersync-%s-%s-to-%s.pdf',
            $filters['type'],
            $filters['from']->format('Ymd'),
            $filters['to']->format('Ymd'),
        );

        return Pdf::loadView('admin.reports.pdf', ['report' => $report])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    public function exportExcel(ReportFilterRequest $request, ReportService $reports): SymfonyResponse
    {
        $filters = $request->filters();
        $report = $reports->generate($filters['type'], $filters['from'], $filters['to']);

        $filename = sprintf(
            'barbersync-%s-%s-to-%s.xlsx',
            $filters['type'],
            $filters['from']->format('Ymd'),
            $filters['to']->format('Ymd'),
        );

        return Excel::download(new ReportExport($report), $filename);
    }
}
