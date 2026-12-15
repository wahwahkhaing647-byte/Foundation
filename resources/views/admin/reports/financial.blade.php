@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Financial Report')
@section('description', 'Review verified income, assistance outflow, and available funds.')
@section('content')
<section class="space-y-5" aria-labelledby="financial-report-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 id="financial-report-heading" class="text-xl font-semibold text-slate-900">Financial Report</h2>
            <p class="mt-1 text-sm text-slate-600">
                Current verified income and assistance balances across all projects.
            </p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('role.reports.financial.pdf', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#123f35] px-4 text-sm font-medium text-white transition hover:bg-[#0d332b]">
                Export PDF
            </a>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to dashboard</a>
        </div>
    </div>

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            ['label' => 'Total Income', 'key' => 'income', 'description' => 'Verified donations only.', 'tone' => 'emerald'],
            ['label' => 'Total Outflow', 'key' => 'paid_assistance', 'description' => 'Assistance marked as paid.', 'tone' => 'amber'],
            ['label' => 'Fund Balance', 'key' => 'fund_balance', 'description' => 'Income less assistance actually paid.', 'tone' => 'sky'],
            ['label' => 'Total Approved Assistance', 'key' => 'approved_assistance', 'description' => 'All approved assistance, paid or unpaid.', 'tone' => 'violet'],
            ['label' => 'Reserved Amount', 'key' => 'awaiting_payment', 'description' => 'Approved assistance not yet marked as paid.', 'tone' => 'amber'],
            ['label' => 'Available for Approvals', 'key' => 'available_balance', 'description' => 'Income less all approved assistance.', 'tone' => 'emerald'],
        ] as $metric)
            <div @class([
                'rounded-xl border bg-white p-5 shadow-sm shadow-slate-900/[0.03]',
                'border-emerald-100' => $metric['tone'] === 'emerald',
                'border-amber-100' => $metric['tone'] === 'amber',
                'border-sky-100' => $metric['tone'] === 'sky',
                'border-violet-100' => $metric['tone'] === 'violet',
            ])>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</dt>
                <dd class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    {{ $currency->format($summary[$metric['key']], 0) }}
                </dd>
                <p class="mt-1 text-sm text-slate-500">{{ $metric['description'] }}</p>
            </div>
        @endforeach
    </dl>

    <p class="text-xs text-slate-500">
        Unverified donation payments are excluded. Assistance counts as outflow when it is marked as paid.
    </p>

    @unless ($hasFinancialRecords)
        <p role="status" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            No donation or assistance application records are available yet.
        </p>
    @endunless
</section>
@endsection
