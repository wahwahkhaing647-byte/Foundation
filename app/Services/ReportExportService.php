<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ReportExportService
{
    public function financial(array $data): Response
    {
        return $this->download('financial', $data);
    }

    public function donations(array $data): Response
    {
        return $this->download('donations', $data);
    }

    public function assistance(array $data): Response
    {
        return $this->download('assistance', $data);
    }

    public function projects(array $data): Response
    {
        return $this->download('projects', $data);
    }

    private function download(string $report, array $data): Response
    {
        $data['generatedAt'] = now()->format('Y-m-d H:i');

        return Pdf::loadView("admin.reports.exports.pdf.{$report}", $data)
            ->setPaper('a4', 'landscape')
            ->download("{$report}-report-".now()->format('Ymd-His').'.pdf');
    }
}
