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
    <p>Current fund snapshot and financial activity for the selected date range.</p>
    <p class="meta">
        Generated {{ $generatedAt }}. Selected period: {{ $filters['from_date'] ?? 'Beginning' }} to {{ $filters['to_date'] ?? 'Today' }}.
        Current snapshot totals are all-time and are not date-filtered.
    </p>

    <h2>Current Fund Snapshot (All Time)</h2>
    <table>
        <thead>
            <tr><th>Metric</th><th>Description</th><th style="text-align:right">Amount</th></tr>
        </thead>
        <tbody>
            @foreach ([
                ['Gross Donations', 'Verified payments before allocation.', 'gross_donations'],
                ['Project Fund Income', 'Verified donations after General Support allocation.', 'income'],
                ['General Support Income', 'Verified allocation snapshots only.', 'general_support_income'],
                ['Paid Operating Expenses', 'Expenses with Paid status only.', 'paid_operating_expenses'],
                ['General Support Balance', 'General Support income less paid expenses.', 'general_support_balance'],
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

    <h2>Selected-Period General Support Activity</h2>
    <table>
        <thead><tr><th>Metric</th><th style="text-align:right">Amount</th></tr></thead>
        <tbody>
            @foreach ([
                ['General Support Income', 'general_support_income'],
                ['Paid Operating Expenses', 'paid_operating_expenses'],
                ['Remaining General Support Balance', 'general_support_balance'],
            ] as [$label, $key])
                <tr><td>{{ $label }}</td><td class="amount">{{ $currency->format($financialDetails['general_support_summary'][$key], 0) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Selected-Period Activity</h2>
    <table>
        <thead>
            <tr><th>Metric</th><th>Description</th><th style="text-align:right">Amount</th></tr>
        </thead>
        <tbody>
            @foreach ([
                ['Selected-period income', 'Donations verified within the selected dates.', 'income'],
                ['Selected-period outflow', 'Assistance paid within the selected dates.', 'outflow'],
                ['Selected-period net activity', 'Selected-period income less selected-period outflow.', 'net_activity'],
            ] as [$label, $description, $key])
                <tr>
                    <td>{{ $label }}</td>
                    <td>{{ $description }}</td>
                    <td class="amount">{{ $currency->format($financialDetails['period_summary'][$key], 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @unless ($hasFinancialRecords)
        <p class="empty">No donation or assistance application records are available yet. All amounts are zero.</p>
    @endunless
    <p class="meta">Unverified donation payments are excluded. Historical verified donations without allocation snapshots remain Project Fund income and are not General Support income. Assistance counts as outflow when marked paid.</p>
</body>
</html>
