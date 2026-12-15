@inject('currency', 'App\Services\CurrencyService')
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Financial Report</title>
    <style>
        @page { margin: 28px; }
        body { color: #1f2937; font: 10px DejaVu Sans, sans-serif; }
        h1 { color: #123f35; font-size: 20px; margin: 0 0 5px; }
        h2 { color: #123f35; font-size: 13px; margin: 22px 0 8px; }
        p { color: #64748b; margin: 4px 0; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #dbe3e1; padding: 9px; text-align: left; }
        th { background: #edf4f1; color: #123f35; }
        td.amount { text-align: right; white-space: nowrap; }
        .meta { font-size: 9px; margin-bottom: 18px; }
        .empty { background: #f8fafc; border: 1px solid #dbe3e1; margin-top: 18px; padding: 12px; }
    </style>
</head>
<body>
    <h1>Financial Report</h1>
    <p>Current verified income and assistance balances across all projects.</p>
    <p class="meta">Generated {{ $generatedAt }}. Overall fund balance is not date-filtered.</p>

    <table>
        <thead>
            <tr><th>Metric</th><th>Description</th><th style="text-align:right">Amount</th></tr>
        </thead>
        <tbody>
            @foreach ([
                ['Total Income', 'Verified donations only.', 'income'],
                ['Total Outflow', 'Assistance marked as paid.', 'paid_assistance'],
                ['Fund Balance', 'Income less assistance actually paid.', 'fund_balance'],
                ['Total Approved Assistance', 'Approved assistance, paid or unpaid.', 'approved_assistance'],
                ['Reserved Amount', 'Approved assistance not yet marked as paid.', 'awaiting_payment'],
                ['Available for Approvals', 'Income less all approved assistance.', 'available_balance'],
            ] as [$label, $description, $key])
                <tr>
                    <td>{{ $label }}</td>
                    <td>{{ $description }}</td>
                    <td class="amount">{{ $currency->format($summary[$key], 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @unless ($hasFinancialRecords)
        <p class="empty">No donation or assistance application records are available yet. All amounts are zero.</p>
    @endunless
    <p class="meta">Unverified donation payments are excluded. Assistance counts as outflow when it is marked as paid.</p>
</body>
</html>
