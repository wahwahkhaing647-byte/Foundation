@inject('currency', 'App\Services\CurrencyService')
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Project Report</title>
    <style>
        @page { margin: 22px; }
        body { color: #1f2937; font: 8px DejaVu Sans, sans-serif; }
        h1 { color: #123f35; font-size: 20px; margin: 0 0 5px; }
        h2 { color: #123f35; font-size: 13px; margin: 18px 0 7px; }
        p { color: #64748b; margin: 4px 0; }
        table { border-collapse: collapse; margin-top: 7px; width: 100%; }
        th, td { border: 1px solid #dbe3e1; padding: 6px; text-align: left; }
        th { background: #edf4f1; color: #123f35; }
        .number { text-align: right; white-space: nowrap; }
        .meta { font-size: 9px; margin-bottom: 13px; }
        .empty { background: #f8fafc; border: 1px solid #dbe3e1; margin-top: 16px; padding: 11px; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>Project Report</h1>
    <p>Project activity and approved assistance using existing grouped fund totals.</p>
    <p class="meta">Generated {{ $generatedAt }}. All projects matching the selected filters are included.</p>

    <h2>Overview</h2>
    <table>
        <thead><tr><th>Metric</th><th class="number">Value</th></tr></thead>
        <tbody>
            <tr><td>Total Projects</td><td class="number">{{ number_format($summary['total_projects']) }}</td></tr>
            <tr><td>Active Projects</td><td class="number">{{ number_format($summary['active_projects']) }}</td></tr>
            <tr><td>Completed Projects</td><td class="number">{{ number_format($summary['completed_projects']) }}</td></tr>
            <tr><td>Total Donations Received</td><td class="number">{{ $currency->format($summary['donations_received'], 0) }}</td></tr>
            <tr><td>Total Assistance Applications</td><td class="number">{{ number_format($summary['assistance_applications']) }}</td></tr>
            <tr><td>Total Approved Assistance Amount</td><td class="number">{{ $currency->format($summary['approved_assistance'], 0) }}</td></tr>
        </tbody>
    </table>

    @unless ($hasProjects)
        <p class="empty">No projects match the selected filters. All amounts and counts are zero.</p>
    @else
        <h2>Project Breakdown</h2>
        <table>
            <thead>
                <tr>
                    <th>Project Name</th>
                    <th>Category</th>
                    <th>Project Status</th>
                    <th class="number">Project Fund Income</th>
                    <th class="number">Assistance Applications</th>
                    <th class="number">Approved Applications</th>
                    <th class="number">Approved Assistance Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($projects as $project)
                    <tr>
                        <td>{{ $project['name'] }}</td>
                        <td>{{ $project['category'] }}</td>
                        <td>{{ $project['status'] }}</td>
                        <td class="number">{{ $currency->format($project['donation_received'], 0) }}</td>
                        <td class="number">{{ number_format($project['assistance_applications']) }}</td>
                        <td class="number">{{ number_format($project['approved_applications']) }}</td>
                        <td class="number">{{ $currency->format($project['approved_assistance'], 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endunless
</body>
</html>
