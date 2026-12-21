@inject('currency', 'App\Services\CurrencyService')
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Financial Assistance Report</title>
    <style>
        @page { margin: 24px; }
        body { color: #1f2937; font: 9px DejaVu Sans, sans-serif; }
        h1 { color: #123f35; font-size: 20px; margin: 0 0 5px; }
        h2 { color: #123f35; font-size: 13px; margin: 20px 0 7px; }
        p { color: #64748b; margin: 4px 0; }
        table { border-collapse: collapse; margin-top: 7px; width: 100%; }
        th, td { border: 1px solid #dbe3e1; padding: 7px; text-align: left; }
        th { background: #edf4f1; color: #123f35; }
        .number { text-align: right; white-space: nowrap; }
        .meta { font-size: 9px; margin-bottom: 15px; }
        .empty { background: #f8fafc; border: 1px solid #dbe3e1; margin-top: 16px; padding: 11px; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>Financial Assistance Report</h1>
    <p>Aggregate application and assistance figures; beneficiary details are not included.</p>
    <p class="meta">
        Generated {{ $generatedAt }}.
        Application created date range: {{ $filters['from_date'] ?? 'Any' }} to {{ $filters['to_date'] ?? 'Any' }}.
        Paid assistance requires an approved application with a recorded payout timestamp.
    </p>

    <h2>Overview</h2>
    <table>
        <thead><tr><th>Metric</th><th class="number">Value</th></tr></thead>
        <tbody>
            @foreach ([
                ['Total Applications', 'total_applications'],
                ['Pending Applications', 'pending_applications'],
                ['Approved Applications', 'approved_applications'],
                ['Rejected Applications', 'rejected_applications'],
                ['Unique Beneficiaries', 'unique_beneficiaries'],
                ['Paid Approved Applications', 'paid_approved_applications'],
                ['Unpaid Approved Applications', 'unpaid_approved_applications'],
            ] as [$label, $key])
                <tr><td>{{ $label }}</td><td class="number">{{ number_format($summary[$key]) }}</td></tr>
            @endforeach
            <tr><td>Total Approved Amount</td><td class="number">{{ $currency->format($summary['approved_amount'], 0) }}</td></tr>
            <tr><td>Total Paid Assistance</td><td class="number">{{ $currency->format($summary['paid_assistance'], 0) }}</td></tr>
        </tbody>
    </table>

    @unless ($hasApplications)
        <p class="empty">No assistance applications match the selected date range. All amounts and counts are zero.</p>
    @else
        <h2>Applications by Status</h2>
        <table>
            <thead><tr><th>Status</th><th class="number">Applications</th></tr></thead>
            <tbody>
                @foreach ($statuses as $status)
                    <tr><td>{{ $status['label'] }}</td><td class="number">{{ number_format($status['application_count']) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <h2>Applications by Project</h2>
        <table>
            <thead>
                <tr>
                    <th>Project</th>
                    <th class="number">Applications</th>
                    <th class="number">Beneficiaries</th>
                    <th class="number">Approved</th>
                    <th class="number">Paid</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr>
                        <td>{{ $project['name'] }}</td>
                        <td class="number">{{ number_format($project['application_count']) }}</td>
                        <td class="number">{{ number_format($project['beneficiary_count']) }}</td>
                        <td class="number">{{ number_format($project['approved_count']) }}</td>
                        <td class="number">{{ number_format($project['paid_count']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No project application activity matches this date range.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endunless
</body>
</html>
