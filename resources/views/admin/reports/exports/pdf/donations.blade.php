@inject('currency', 'App\Services\CurrencyService')
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Donation Report</title>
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
    <h1>Donation Report</h1>
    <p>Donation records and payment attempts are reported separately.</p>
    <p class="meta">
        Generated {{ $generatedAt }}.
        Date range: {{ $filters['from_date'] ?? 'Any' }} to {{ $filters['to_date'] ?? 'Any' }}.
        Donation records use donation date; received payments use verification date; pending attempts use submission date;
        rejected attempts use review date.
    </p>

    <h2>Overview</h2>
    <table>
        <thead><tr><th>Metric</th><th class="number">Count</th><th class="number">Amount</th></tr></thead>
        <tbody>
            @foreach ([
                ['Total Donations', 'total_donations', 'total_donation_amount'],
                ['Verified Donations', 'verified_donations', 'verified_donation_amount'],
                ['Pending Payments', 'pending_payments', 'pending_payment_amount'],
                ['Rejected Payments', 'rejected_payments', 'rejected_payment_amount'],
            ] as [$label, $countKey, $amountKey])
                <tr>
                    <td>{{ $label }}</td>
                    <td class="number">{{ number_format($summary[$countKey]) }}</td>
                    <td class="number">{{ $currency->format($summary[$amountKey], 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @unless ($hasDonationRecords)
        <p class="empty">No donation records match the selected date range. All amounts are zero.</p>
    @else
        <h2>Verified Donations by Payment Method</h2>
        <table>
            <thead><tr><th>Payment Method</th><th class="number">Donations</th><th class="number">Verified Amount</th></tr></thead>
            <tbody>
                @foreach ($paymentMethods as $method)
                    <tr>
                        <td>{{ $method['label'] }}</td>
                        <td class="number">{{ number_format($method['donation_count']) }}</td>
                        <td class="number">{{ $currency->format($method['verified_amount'], 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>Donations by Project</h2>
        <table>
            <thead>
                <tr>
                    <th>Project</th>
                    <th class="number">Donation Records</th>
                    <th class="number">Recorded Amount</th>
                    <th class="number">Verified Donations</th>
                    <th class="number">Verified Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr>
                        <td>{{ $project->name }}</td>
                        <td class="number">{{ number_format($project->donation_count) }}</td>
                        <td class="number">{{ $currency->format($project->donation_amount, 0) }}</td>
                        <td class="number">{{ number_format($project->verified_count) }}</td>
                        <td class="number">{{ $currency->format($project->verified_amount, 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No project donation activity matches this date range.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endunless
</body>
</html>
