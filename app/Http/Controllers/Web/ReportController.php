<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Rules\MasterDataItemRule;
use App\Services\ReportExportService;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ReportExportService $reportExports
    ) {
        parent::__construct($reports);
    }

    public function financial(Request $request): View
    {
        return view('admin.reports.financial', $this->reports->financial(
            $this->financialDateFilters($request)
        ));
    }

    public function financialPdf(Request $request): Response
    {
        return $this->reportExports->financial($this->reports->financial(
            $this->financialDateFilters($request)
        ));
    }

    public function financialCsv(Request $request): StreamedResponse
    {
        return $this->reportExports->financialCsv($this->reports->financial(
            $this->financialDateFilters($request)
        ));
    }

    public function donations(Request $request): View
    {
        $filters = $this->dateFilters($request);

        return view('admin.reports.donations', $this->reports->donations($filters));
    }

    public function donationsPdf(Request $request): Response
    {
        return $this->reportExports->donations(
            $this->reports->donations($this->dateFilters($request))
        );
    }

    public function assistance(Request $request): View
    {
        $filters = $this->dateFilters($request);

        return view('admin.reports.assistance', $this->reports->assistance($filters));
    }

    public function assistancePdf(Request $request): Response
    {
        return $this->reportExports->assistance(
            $this->reports->assistance($this->dateFilters($request))
        );
    }

    public function assistanceCsv(Request $request): StreamedResponse
    {
        return $this->reportExports->assistanceCsv(
            $this->reports->assistance($this->dateFilters($request))
        );
    }

    public function projects(Request $request): View
    {
        $filters = $this->projectFilters($request);

        return view('admin.reports.projects', $this->reports->projects($filters));
    }

    public function projectsPdf(Request $request): Response
    {
        return $this->reportExports->projects(
            $this->reports->projectsForExport($this->projectFilters($request))
        );
    }

    public function projectsCsv(Request $request): StreamedResponse
    {
        return $this->reportExports->projectsCsv(
            $this->reports->projectsForExport($this->projectFilters($request))
        );
    }

    private function dateFilters(Request $request): array
    {
        return $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ]);
    }

    private function financialDateFilters(Request $request): array
    {
        if (filled($request->input('from_date')) && ! filled($request->input('to_date'))) {
            $request->merge(['to_date' => today()->toDateString()]);
        }

        $filters = $this->dateFilters($request);

        if (! filled($filters['from_date'] ?? null) && ! filled($filters['to_date'] ?? null)) {
            return [
                'from_date' => today()->startOfMonth()->toDateString(),
                'to_date' => today()->toDateString(),
            ];
        }

        return $filters;
    }

    private function projectFilters(Request $request): array
    {
        return $request->validate([
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'status_id' => ['nullable', 'integer', MasterDataItemRule::inCategory('project-status')],
        ]);
    }
}
