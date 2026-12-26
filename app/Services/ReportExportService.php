<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function financial(array $data): Response
    {
        return $this->download('financial', $data);
    }

    public function financialCsv(array $data): StreamedResponse
    {
        $filename = 'financial-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($data): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Financial Report']);
            fputcsv($output, ['From Date', $data['filters']['from_date'] ?? 'Any']);
            fputcsv($output, ['To Date', $data['filters']['to_date'] ?? 'Any']);
            fputcsv($output, []);
            fputcsv($output, ['Current Fund Snapshot (All Time)']);
            fputcsv($output, ['Metric', 'Amount']);

            foreach ([
                'Gross Donations' => 'gross_donations',
                'Project Fund Income' => 'income',
                'General Support Income' => 'general_support_income',
                'Paid Operating Expenses' => 'paid_operating_expenses',
                'General Support Balance' => 'general_support_balance',
                'Total Outflow' => 'paid_assistance',
                'Fund Balance' => 'fund_balance',
                'Total Approved Assistance' => 'approved_assistance',
                'Reserved Amount' => 'awaiting_payment',
                'Available for Approvals' => 'available_balance',
            ] as $label => $key) {
                fputcsv($output, [$label, $data['summary'][$key]]);
            }

            fputcsv($output, []);
            fputcsv($output, ['Selected-Period Activity']);
            fputcsv($output, ['Selected-period income', $data['financialDetails']['period_summary']['income']]);
            fputcsv($output, ['Selected-period outflow', $data['financialDetails']['period_summary']['outflow']]);
            fputcsv($output, ['Selected-period net activity', $data['financialDetails']['period_summary']['net_activity']]);
            foreach ([
                'General Support Income' => 'general_support_income',
                'Paid Operating Expenses' => 'paid_operating_expenses',
                'Remaining General Support Balance' => 'general_support_balance',
            ] as $label => $key) {
                fputcsv($output, [$label, $data['financialDetails']['general_support_summary'][$key]]);
            }
            fputcsv($output, []);
            fputcsv($output, ['Date', 'Project', 'Transaction Type', 'Amount', 'Method', 'Status']);

            foreach ($data['financialDetails']['recent_transactions'] as $transaction) {
                $projectName = $transaction['project'];
                if (preg_match('/^[=+\-@]/', $projectName) === 1) {
                    $projectName = "'".$projectName;
                }

                fputcsv($output, [
                    $transaction['date']->format('Y-m-d'),
                    $projectName,
                    $transaction['type'],
                    $transaction['amount'],
                    $transaction['method'],
                    $transaction['status'],
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function donations(array $data): Response
    {
        return $this->download('donations', $data);
    }

    public function assistance(array $data): Response
    {
        return $this->download('assistance', $data);
    }

    public function assistanceCsv(array $data): StreamedResponse
    {
        $filename = 'financial-assistance-report-'.now()->format('Ymd-His').'.csv';
        $safeCsvText = static fn (?string $value): string => $value !== null
            && preg_match('/^[=+\-@]/', $value) === 1
                ? "'".$value
                : ($value ?? '');

        return response()->streamDownload(static function () use ($data, $safeCsvText): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Financial Assistance Report']);
            fputcsv($output, ['Created From', $data['filters']['from_date'] ?? 'Any']);
            fputcsv($output, ['Created To', $data['filters']['to_date'] ?? 'Any']);
            fputcsv($output, []);
            fputcsv($output, ['Metric', 'Value']);

            foreach ([
                'Total Applications' => 'total_applications',
                'Pending Applications' => 'pending_applications',
                'Approved Applications' => 'approved_applications',
                'Rejected Applications' => 'rejected_applications',
                'Unique Beneficiaries' => 'unique_beneficiaries',
                'Paid Approved Applications' => 'paid_approved_applications',
                'Unpaid Approved Applications' => 'unpaid_approved_applications',
                'Total Approved Amount' => 'approved_amount',
                'Total Paid Assistance' => 'paid_assistance',
            ] as $label => $key) {
                fputcsv($output, [$label, $data['summary'][$key]]);
            }

            fputcsv($output, []);
            fputcsv($output, ['Applications by Status']);
            fputcsv($output, ['Status', 'Applications', 'Percent', 'Approved Amount']);

            foreach ($data['statuses'] as $status) {
                $totalApplications = (int) $data['summary']['total_applications'];
                $percentage = $totalApplications > 0
                    ? round((int) $status['application_count'] / $totalApplications * 100, 1)
                    : 0;

                fputcsv($output, [
                    $safeCsvText($status['label']),
                    $status['application_count'],
                    $percentage.'%',
                    $status['approved_amount'],
                ]);
            }

            fputcsv($output, []);
            fputcsv($output, [
                'Applications by Project',
            ]);
            fputcsv($output, [
                'Project',
                'Applications',
                'Approved',
                'Pending',
                'Rejected',
                'Beneficiaries',
                'Paid Applications',
                'Approved Amount',
                'Paid Amount',
                'Disbursement Progress',
            ]);

            foreach ($data['projects'] as $project) {
                fputcsv($output, [
                    $safeCsvText($project['name']),
                    $project['application_count'],
                    $project['approved_count'],
                    $project['pending_count'],
                    $project['rejected_count'],
                    $project['beneficiary_count'],
                    $project['paid_count'],
                    $project['approved_amount'],
                    $project['paid_amount'],
                    $project['disbursement_percent'].'%',
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function projects(array $data): Response
    {
        return $this->download('projects', $data);
    }

    public function projectsCsv(array $data): StreamedResponse
    {
        $filename = 'project-report-'.now()->format('Ymd-His').'.csv';
        $safeCsvText = static fn (string $value): string => preg_match('/^[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;

        return response()->streamDownload(static function () use ($data, $safeCsvText): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Project Report']);
            fputcsv($output, []);
            fputcsv($output, ['Metric', 'Value']);
            fputcsv($output, ['Total Projects', $data['summary']['total_projects']]);
            fputcsv($output, ['Active Projects', $data['summary']['active_projects']]);
            fputcsv($output, ['Pending Projects', $data['summary']['pending_projects']]);
            fputcsv($output, ['Completed Projects', $data['summary']['completed_projects']]);
            fputcsv($output, ['Total Donations Received', $data['summary']['donations_received']]);
            fputcsv($output, ['Total Assistance Applications', $data['summary']['assistance_applications']]);
            fputcsv($output, ['Total Approved Assistance Amount', $data['summary']['approved_assistance']]);
            fputcsv($output, []);
            fputcsv($output, [
                'Project Name',
                'Category',
                'Status',
                'Donation Received',
                'Assistance Applications',
                'Approved Applications',
                'Approved Assistance Amount',
            ]);

            foreach ($data['projects'] as $project) {
                fputcsv($output, [
                    $safeCsvText($project['name']),
                    $safeCsvText($project['category']),
                    $safeCsvText($project['status']),
                    $project['donation_received'],
                    $project['assistance_applications'],
                    $project['approved_applications'],
                    $project['approved_assistance'],
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function download(string $report, array $data): Response
    {
        $data['generatedAt'] = now()->format('Y-m-d H:i');

        return Pdf::loadView("admin.reports.exports.pdf.{$report}", $data)
            ->setPaper('a4', 'landscape')
            ->download("{$report}-report-".now()->format('Ymd-His').'.pdf');
    }
}
