<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;

class FinancialAssistanceApplicationCsvExporter
{
    /**
     * @param resource $output
     */
    public function write(Builder $applications, $output): void
    {
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, [
            'Case ID',
            'Applicant',
            'Email',
            'Project',
            'Requested Amount',
            'Approved Amount',
            'Status',
            'Submitted Date',
        ]);

        $applications->chunkById(500, static function ($records) use ($output): void {
            foreach ($records as $application) {
                fputcsv($output, [
                    $application->getKey(),
                    self::safeText($application->user?->name),
                    self::safeText($application->user?->email),
                    self::safeText($application->project?->name),
                    $application->requested_amount,
                    $application->approved_amount,
                    self::safeText($application->status?->label ?? $application->status?->value),
                    $application->created_at?->format('Y-m-d') ?? '',
                ]);
            }
        });
    }

    private static function safeText(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return preg_match('/^[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
