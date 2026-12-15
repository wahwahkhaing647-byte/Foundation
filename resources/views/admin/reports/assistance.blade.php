@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Financial Assistance Report')
@section('description', 'Review application status, approved assistance, and recorded disbursements.')
@section('content')
<section class="space-y-5" aria-labelledby="assistance-report-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 id="assistance-report-heading" class="text-xl font-semibold text-slate-900">Financial Assistance Report</h2>
            <p class="mt-1 text-sm text-slate-600">
                Review application counts and approved assistance without exposing beneficiary details.
            </p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('role.reports.assistance.pdf', [
                'roleSlug' => request()->route('roleSlug'),
                ...array_filter($filters, static fn ($value) => filled($value)),
            ]) }}"
                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#123f35] px-4 text-sm font-medium text-white transition hover:bg-[#0d332b]">
                Export PDF
            </a>
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to dashboard</a>
        </div>
    </div>

    <form method="GET" action="{{ route('role.reports.assistance', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-end">
        <div>
            <label for="from_date" class="mb-1 block text-xs font-medium text-slate-600">Application created from</label>
            <input id="from_date" name="from_date" type="date" value="{{ $filters['from_date'] ?? '' }}"
                class="form-input w-full sm:w-44">
        </div>
        <div>
            <label for="to_date" class="mb-1 block text-xs font-medium text-slate-600">Application created to</label>
            <input id="to_date" name="to_date" type="date" value="{{ $filters['to_date'] ?? '' }}"
                class="form-input w-full sm:w-44">
        </div>
        <button type="submit"
            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#123f35] px-4 text-sm font-medium text-white transition hover:bg-[#0d332b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
            Filter
        </button>
        <a href="{{ route('role.reports.assistance', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
            Clear
        </a>
    </form>

    <p class="text-xs leading-5 text-slate-500">
        Date ranges filter applications by <code class="font-medium">financial_assistance_applications.created_at</code>.
        Statuses are current application states; the system does not retain historical approval or rejection events.
        Paid assistance includes approved applications with <code class="font-medium">disbursed_at</code> set.
    </p>

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            ['label' => 'Total Applications', 'key' => 'total_applications', 'tone' => 'emerald'],
            ['label' => 'Pending Applications', 'key' => 'pending_applications', 'tone' => 'amber'],
            ['label' => 'Approved Applications', 'key' => 'approved_applications', 'tone' => 'sky'],
            ['label' => 'Rejected Applications', 'key' => 'rejected_applications', 'tone' => 'rose'],
        ] as $metric)
            <div @class([
                'rounded-xl border bg-white p-5 shadow-sm shadow-slate-900/[0.03]',
                'border-emerald-100' => $metric['tone'] === 'emerald',
                'border-amber-100' => $metric['tone'] === 'amber',
                'border-sky-100' => $metric['tone'] === 'sky',
                'border-rose-100' => $metric['tone'] === 'rose',
            ])>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</dt>
                <dd class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($summary[$metric['key']]) }}
                </dd>
                <p class="mt-1 text-sm text-slate-500">Applications in the selected created-date range.</p>
            </div>
        @endforeach

        <div class="rounded-xl border border-violet-100 bg-white p-5 shadow-sm shadow-slate-900/[0.03]">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Approved Amount</dt>
            <dd class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                {{ $currency->format($summary['approved_amount'], 0) }}
            </dd>
            <p class="mt-1 text-sm text-slate-500">Approved applications only, using approved amounts.</p>
        </div>
        <div class="rounded-xl border border-teal-100 bg-white p-5 shadow-sm shadow-slate-900/[0.03]">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Paid Assistance</dt>
            <dd class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                {{ $currency->format($summary['paid_assistance'], 0) }}
            </dd>
            <p class="mt-1 text-sm text-slate-500">Approved applications with a recorded disbursement.</p>
        </div>
    </dl>

    @unless ($hasApplications)
        <div role="status" class="rounded-xl border border-slate-200 bg-white px-5 py-6 text-center shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">No assistance applications in this date range</h3>
            <p class="mt-1 text-sm text-slate-500">Try another date range or clear the filters to see all applications.</p>
        </div>
    @else
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)]">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="application-status-heading">
                <div class="mb-5">
                    <h3 id="application-status-heading" class="text-base font-semibold text-slate-900">Applications by Status</h3>
                    <p class="mt-1 text-sm text-slate-500">Current status of applications created in the selected period.</p>
                </div>
                <div class="space-y-4">
                    @foreach ($statuses as $status)
                        <div class="grid gap-2 sm:grid-cols-[9rem_minmax(0,1fr)_auto] sm:items-center">
                            <span class="text-sm font-medium text-slate-700">{{ $status['label'] }}</span>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="img"
                                aria-label="{{ $status['label'] }} application count chart">
                                <div class="h-full rounded-full bg-emerald-700 transition-all"
                                    style="width: {{ $status['bar_percent'] }}%"></div>
                            </div>
                            <span class="text-sm font-semibold tabular-nums text-slate-800 sm:min-w-16 sm:text-right">
                                {{ number_format($status['application_count']) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="grid gap-4 sm:grid-cols-3 xl:grid-cols-1" aria-label="Beneficiary and disbursement counts">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unique Beneficiaries</p>
                    <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                        {{ number_format($summary['unique_beneficiaries']) }}
                    </p>
                    <p class="mt-1 text-sm text-slate-500">Distinct applicants in this created-date range.</p>
                </div>
                <div class="rounded-xl border border-emerald-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Paid Approved Applications</p>
                    <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                        {{ number_format($summary['paid_approved_applications']) }}
                    </p>
                    <p class="mt-1 text-sm text-slate-500">Approved applications with disbursed_at set.</p>
                </div>
                <div class="rounded-xl border border-amber-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unpaid Approved Applications</p>
                    <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                        {{ number_format($summary['unpaid_approved_applications']) }}
                    </p>
                    <p class="mt-1 text-sm text-slate-500">Approved applications not yet disbursed.</p>
                </div>
            </section>
        </div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="project-breakdown-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 id="project-breakdown-heading" class="text-base font-semibold text-slate-900">Applications by Project</h3>
                <p class="mt-1 text-sm text-slate-500">Counts show current status, distinct beneficiaries, and recorded disbursement state.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Project</th>
                            <th scope="col" class="min-w-40 px-5 py-3">Applications</th>
                            <th scope="col" class="px-5 py-3 text-right">Beneficiaries</th>
                            <th scope="col" class="px-5 py-3 text-right">Approved</th>
                            <th scope="col" class="px-5 py-3 text-right">Paid</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($projects as $project)
                            <tr class="hover:bg-slate-50/70">
                                <th scope="row" class="whitespace-nowrap px-5 py-3 font-medium text-slate-800">
                                    {{ $project['name'] }}
                                </th>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="min-w-8 tabular-nums text-slate-700">{{ number_format($project['application_count']) }}</span>
                                        <div class="h-1.5 min-w-20 flex-1 overflow-hidden rounded-full bg-slate-100"
                                            role="img" aria-label="{{ $project['name'] }} application count chart">
                                            <div class="h-full rounded-full bg-emerald-700"
                                                style="width: {{ $project['bar_percent'] }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($project['beneficiary_count']) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($project['approved_count']) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-emerald-800">
                                    {{ number_format($project['paid_count']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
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
