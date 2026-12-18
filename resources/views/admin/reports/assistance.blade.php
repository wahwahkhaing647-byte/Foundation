@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Financial Assistance Report')
@section('description', 'Comprehensive overview of application status, approved assistance, and recorded disbursements.')
@section('content')
@php
    $today = \Illuminate\Support\Carbon::today();
    $fromDate = $filters['from_date'] ?? '';
    $toDate = $filters['to_date'] ?? '';
    $roleParams = ['roleSlug' => request()->route('roleSlug')];
    $datePresets = [
        'This Month' => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()],
        'Last 30 Days' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
        'Q'.$today->quarter.' '.$today->year => [$today->copy()->startOfQuarter()->toDateString(), $today->toDateString()],
        'Year to Date' => [$today->copy()->startOfYear()->toDateString(), $today->toDateString()],
    ];
    $paidPercent = $summary['paid_disbursement_percent'];
    $projectCount = $projects->count();
    $filterUrl = fn (string $from, string $to) => route('role.reports.assistance', [
        ...$roleParams,
        'from_date' => $from,
        'to_date' => $to,
    ]);
@endphp

<section class="space-y-3" aria-labelledby="assistance-report-heading">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500">
        <span>Reports</span>
        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
        <span class="font-semibold text-slate-700">Financial Assistance Report</span>
    </nav>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="assistance-report-heading" class="text-lg font-semibold text-slate-900">Financial Assistance Report</h2>
            <p class="mt-1 text-sm text-slate-600">Comprehensive overview of application status, approved assistance, and recorded disbursements.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('role.reports.assistance.pdf', $roleParams + array_filter($filters, static fn ($value) => filled($value))) }}"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-lg bg-emerald-900 px-3 text-xs font-medium text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                <x-icon name="file-text" class="h-3.5 w-3.5" />
                Export PDF
            </a>
            <a href="{{ route('role.reports.assistance.csv', $roleParams + array_filter($filters, static fn ($value) => filled($value))) }}"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                <x-icon name="download" class="h-3.5 w-3.5" />
                Export CSV
            </a>
            <a href="{{ route('role.dashboard', $roleParams) }}"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                Back to dashboard
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('role.reports.assistance', $roleParams) }}"
        class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:px-4">
        <p class="mb-2 text-[10px] font-semibold uppercase tracking-wide text-slate-600">Filter by date range</p>
        <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_16rem] xl:items-center">
            <div class="flex flex-wrap items-end gap-2">
                <label for="assistance_from_date" class="min-w-[8rem] flex-1 text-[10px] font-medium text-slate-700 sm:flex-none">
                    Created From
                    <input id="assistance_from_date" name="from_date" type="date" value="{{ $fromDate }}"
                        class="form-input mt-1 h-8 w-full text-xs sm:w-32">
                </label>
                <label for="assistance_to_date" class="min-w-[8rem] flex-1 text-[10px] font-medium text-slate-700 sm:flex-none">
                    Created To
                    <input id="assistance_to_date" name="to_date" type="date" value="{{ $toDate }}"
                        class="form-input mt-1 h-8 w-full text-xs sm:w-32">
                </label>
                @foreach ($datePresets as $label => [$presetFrom, $presetTo])
                    <a href="{{ $filterUrl($presetFrom, $presetTo) }}"
                        class="inline-flex min-h-8 items-center justify-center whitespace-nowrap rounded-full border border-slate-200 bg-white px-2.5 text-[10px] font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                        {{ $label }}
                    </a>
                @endforeach

            </div>
            <div>
            <button type="submit"
                    class="inline-flex min-h-8 items-center justify-center rounded-lg bg-emerald-700 px-3 text-[10px] font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    <x-icon name="filter" class="mr-1.5 h-3.5 w-3.5" />
                    Apply Filter
                </button>
                <a href="{{ route('role.reports.assistance', $roleParams) }}"
                    class="inline-flex min-h-8 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-[10px] font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                    Reset
                </a>
                </div>
            {{-- <p class="flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 text-[10px] leading-4 text-slate-600">
                <x-icon name="circle-help" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-500" />
                Paid assistance includes approved applications with a recorded disbursement date.
            </p> --}}
        </div>
    </form>

    <dl class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6" aria-label="Assistance summary">
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-600">Total Applications</dt>
                <x-icon name="activity" class="h-4 w-4 text-emerald-700" />
            </div>
            <dd class="mt-1 text-xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($summary['total_applications']) }}</dd>
            <p class="mt-1 text-[10px] text-slate-500">Applications in selected range</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-600">Pending Applications</dt>
                <x-icon name="clock-3" class="h-4 w-4 text-emerald-600" />
            </div>
            <dd class="mt-1 text-xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($summary['pending_applications']) }}</dd>
            <p class="mt-1 text-[10px] text-slate-500">Awaiting administrative review</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-600">Approved Applications</dt>
                <x-icon name="check-circle" class="h-4 w-4 text-emerald-700" />
            </div>
            <dd class="mt-1 text-xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($summary['approved_applications']) }}</dd>
            <p class="mt-1 text-[10px] text-slate-500">
                {{ $summary['total_applications'] > 0 ? number_format($summary['approved_applications'] / $summary['total_applications'] * 100, 0) : 0 }}% approval rate
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-600">Rejected Applications</dt>
                <x-icon name="x" class="h-4 w-4 text-slate-400" />
            </div>
            <dd class="mt-1 text-xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($summary['rejected_applications']) }}</dd>
            <p class="mt-1 text-[10px] text-slate-500">Applications declined</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-600">Total Approved Amount</dt>
                <x-icon name="coins" class="h-4 w-4 text-emerald-700" />
            </div>
            <dd class="mt-1 truncate text-base font-bold tracking-tight text-slate-900 tabular-nums">{{ $currency->format($summary['approved_amount'], 0) }}</dd>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Approved assistance amount">
                <div class="h-full rounded-full bg-emerald-600" style="width: {{ $paidPercent }}%"></div>
            </div>
            <p class="mt-1 text-[10px] text-slate-500">Approved funds</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-600">Total Paid Assistance</dt>
                <x-icon name="wallet" class="h-4 w-4 text-emerald-700" />
            </div>
            <dd class="mt-1 truncate text-base font-bold tracking-tight text-slate-900 tabular-nums">{{ $currency->format($summary['paid_assistance'], 0) }}</dd>
            <span class="mt-1 inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-semibold text-emerald-900">
                {{ number_format($paidPercent, 0) }}% disbursed
            </span>
        </div>
    </dl>

    @unless ($hasApplications)
        <div role="status" class="rounded-xl border border-slate-200 bg-white px-5 py-8 text-center shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">No assistance applications in this date range</h3>
            <p class="mt-1 text-sm text-slate-500">Try another date range or reset the filters to see all applications.</p>
        </div>
    @else
        <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.08fr)]">
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" aria-labelledby="application-status-heading">
                <div class="mb-3">
                    <h3 id="application-status-heading" class="text-sm font-semibold text-slate-900">Applications by Status</h3>
                    <p class="mt-0.5 text-[11px] text-slate-500">Current status of applications created in the selected period</p>
                </div>
                <div class="space-y-3">
                    @foreach ($statuses as $status)
                        @php
                            $statusPercent = rtrim(rtrim(number_format($status['bar_percent'], 1), '0'), '.');
                        @endphp
                        <div class="grid gap-1.5 sm:grid-cols-[minmax(7rem,0.9fr)_minmax(0,1.5fr)_minmax(6rem,auto)] sm:items-center">
                            <div>
                                <p class="text-[11px] font-medium text-slate-700">
                                    {{ $status['label'] }} {{ number_format($status['application_count']) }} ({{ $statusPercent }}%)
                                </p>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="img"
                                aria-label="{{ $status['label'] }} application count chart">
                                <div @class([
                                    'h-full rounded-full transition-all',
                                    'bg-emerald-500' => $status['key'] === 'approved',
                                    'bg-slate-300' => $status['key'] === 'pending',
                                    'bg-rose-400' => $status['key'] === 'rejected',
                                    'bg-emerald-600' => ! in_array($status['key'], ['approved', 'pending', 'rejected'], true),
                                ]) style="width: {{ $status['bar_percent'] }}%"></div>
                            </div>
                            <span class="text-right text-[11px] font-semibold tabular-nums text-slate-800">
                                {{ $currency->format($status['approved_amount'], 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" aria-labelledby="beneficiary-breakdown-heading">
                <div class="mb-3">
                    <h3 id="beneficiary-breakdown-heading" class="text-sm font-semibold text-slate-900">Beneficiary &amp; Disbursal Breakdown</h3>
                </div>
                <div class="grid gap-2 sm:grid-cols-3">
                    <article class="rounded-lg bg-slate-50 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[10px] font-medium text-slate-600">Unique Beneficiaries</p>
                            <x-icon name="users" class="h-4 w-4 text-emerald-700" />
                        </div>
                        <p class="mt-1 text-xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($summary['unique_beneficiaries']) }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-500">Distinct applicants</p>
                    </article>
                    <article class="rounded-lg bg-slate-50 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[10px] font-medium text-slate-600">Paid Approved Applications</p>
                            <x-icon name="check-circle" class="h-4 w-4 text-emerald-700" />
                        </div>
                        <p class="mt-1 text-xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($summary['paid_approved_applications']) }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-500">Disbursed to date</p>
                    </article>
                    <article class="rounded-lg bg-slate-50 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[10px] font-medium text-slate-600">Unpaid Approved Applications</p>
                            <x-icon name="clock-3" class="h-4 w-4 text-amber-700" />
                        </div>
                        <p class="mt-1 text-xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($summary['unpaid_approved_applications']) }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-500">Pending disbursal</p>
                    </article>
                </div>
            </section>
        </div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="project-breakdown-heading">
            <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 px-4 py-3.5">
                <div>
                    <h3 id="project-breakdown-heading" class="text-sm font-semibold text-slate-900">Applications by Project</h3>
                    <p class="mt-0.5 text-[11px] text-slate-500">Counts show current status, distinct beneficiaries, and recorded disbursement state.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                    {{ number_format($projectCount) }} {{ \Illuminate\Support\Str::plural('project', $projectCount) }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-[1050px] w-full divide-y divide-slate-100 text-[11px]">
                    <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-3 py-2.5">Project</th>
                            <th scope="col" class="px-3 py-2.5">Total Applications</th>
                            <th scope="col" class="min-w-52 px-3 py-2.5">Status Breakdown</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Beneficiaries</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Approved Amount</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Paid Amount</th>
                            <th scope="col" class="px-3 py-2.5">Disbursement Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($projects as $project)
                            @php
                                $projectTotal = max(1, $project['application_count']);
                                $approvedWidth = $project['approved_count'] / $projectTotal * 100;
                                $pendingWidth = $project['pending_count'] / $projectTotal * 100;
                                $rejectedWidth = $project['rejected_count'] / $projectTotal * 100;
                            @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                <th scope="row" class="whitespace-nowrap px-3 py-3 text-left font-semibold text-slate-800">
                                    <span class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-md bg-slate-100 text-slate-600">
                                            <x-icon name="house" class="h-3.5 w-3.5" />
                                        </span>
                                        {{ $project['name'] }}
                                    </span>
                                </th>
                                <td class="whitespace-nowrap px-3 py-3 text-slate-700">
                                    {{ number_format($project['application_count']) }}
                                    {{ \Illuminate\Support\Str::plural('Application', $project['application_count']) }}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex h-2 overflow-hidden rounded-full bg-slate-100" role="img"
                                        aria-label="{{ $project['name'] }} application status breakdown">
                                        <span class="h-full bg-emerald-500" style="width: {{ $approvedWidth }}%"></span>
                                        <span class="h-full bg-amber-400" style="width: {{ $pendingWidth }}%"></span>
                                        <span class="h-full bg-rose-400" style="width: {{ $rejectedWidth }}%"></span>
                                    </div>
                                    <p class="mt-1 whitespace-nowrap text-[9px] text-slate-500">
                                        {{ number_format($project['approved_count']) }} Approved
                                        <span class="mx-1 text-slate-300">·</span>
                                        {{ number_format($project['pending_count']) }} Pending
                                        <span class="mx-1 text-slate-300">·</span>
                                        {{ number_format($project['rejected_count']) }} Rejected
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-slate-700">
                                    {{ number_format($project['beneficiary_count']) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right font-medium tabular-nums text-slate-800">
                                    {{ $currency->format($project['approved_amount'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right font-medium tabular-nums text-slate-800">
                                    {{ $currency->format($project['paid_amount'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-1 text-[9px] font-semibold',
                                        'bg-emerald-100 text-emerald-900' => $project['disbursement_percent'] >= 100,
                                        'bg-amber-100 text-amber-900' => $project['disbursement_percent'] > 0 && $project['disbursement_percent'] < 100,
                                        'bg-slate-100 text-slate-700' => $project['disbursement_percent'] <= 0,
                                    ])>
                                        {{ number_format($project['disbursement_percent'], 0) }}% Disbursed
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-500">
                                    No project application activity matches this date range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endunless
</section>
@endsection
