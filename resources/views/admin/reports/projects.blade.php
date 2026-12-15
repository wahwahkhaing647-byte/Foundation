@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Project Report')
@section('description', 'Review project status, verified donations, and assistance activity.')
@section('content')
<section class="space-y-5" aria-labelledby="project-report-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 id="project-report-heading" class="text-xl font-semibold text-slate-900">Project Report</h2>
            <p class="mt-1 text-sm text-slate-600">
                Compare project activity and approved assistance using the system’s existing fund totals.
            </p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('role.reports.projects.pdf', [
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

    <form method="GET" action="{{ route('role.reports.projects', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-end">
        <div class="min-w-44 flex-1">
            <label for="project_id" class="mb-1 block text-xs font-medium text-slate-600">Project</label>
            <select id="project_id" name="project_id" class="form-select w-full">
                <option value="">All projects</option>
                @foreach ($filterOptions['projects'] as $projectOption)
                    <option value="{{ $projectOption->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $projectOption->id)>
                        {{ $projectOption->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="min-w-40">
            <label for="category_id" class="mb-1 block text-xs font-medium text-slate-600">Category</label>
            <select id="category_id" name="category_id" class="form-select w-full">
                <option value="">All categories</option>
                @foreach ($filterOptions['categories'] as $categoryOption)
                    <option value="{{ $categoryOption->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $categoryOption->id)>
                        {{ $categoryOption->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="min-w-40">
            <label for="status_id" class="mb-1 block text-xs font-medium text-slate-600">Project status</label>
            <select id="status_id" name="status_id" class="form-select w-full">
                <option value="">All statuses</option>
                @foreach ($filterOptions['statuses'] as $statusOption)
                    <option value="{{ $statusOption->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $statusOption->id)>
                        {{ $statusOption->label ?: $statusOption->value }}
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit"
            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#123f35] px-4 text-sm font-medium text-white transition hover:bg-[#0d332b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
            Filter
        </button>
        <a href="{{ route('role.reports.projects', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
            Clear
        </a>
    </form>

    @unless ($filterOptions['has_completed_status'])
        <p role="note" class="text-xs leading-5 text-amber-800">
            The project-status master data does not currently define a completed status, so Completed Projects is zero.
        </p>
    @endunless

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            ['label' => 'Total Projects', 'key' => 'total_projects', 'tone' => 'emerald'],
            ['label' => 'Active Projects', 'key' => 'active_projects', 'tone' => 'sky'],
            ['label' => 'Completed Projects', 'key' => 'completed_projects', 'tone' => 'violet'],
            ['label' => 'Total Donations Received', 'key' => 'donations_received', 'money' => true, 'tone' => 'emerald'],
            ['label' => 'Total Assistance Applications', 'key' => 'assistance_applications', 'tone' => 'amber'],
            ['label' => 'Total Approved Assistance Amount', 'key' => 'approved_assistance', 'money' => true, 'tone' => 'violet'],
        ] as $metric)
            <div @class([
                'rounded-xl border bg-white p-5 shadow-sm shadow-slate-900/[0.03]',
                'border-emerald-100' => $metric['tone'] === 'emerald',
                'border-sky-100' => $metric['tone'] === 'sky',
                'border-violet-100' => $metric['tone'] === 'violet',
                'border-amber-100' => $metric['tone'] === 'amber',
            ])>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</dt>
                <dd class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    @if ($metric['money'] ?? false)
                        {{ $currency->format($summary[$metric['key']], 0) }}
                    @else
                        {{ number_format($summary[$metric['key']]) }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>

    <p class="text-xs leading-5 text-slate-500">
        Donation totals include verified donations once per donation. Approved assistance amounts use the existing project fund calculations;
        paid assistance is recognized only when <code class="font-medium">disbursed_at</code> is set.
    </p>

    @unless ($hasProjects)
        <div role="status" class="rounded-xl border border-slate-200 bg-white px-5 py-6 text-center shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">No projects match these filters</h3>
            <p class="mt-1 text-sm text-slate-500">Adjust or clear the project, category, and status filters to see project activity.</p>
        </div>
    @else
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="project-breakdown-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 id="project-breakdown-heading" class="text-base font-semibold text-slate-900">Project Breakdown</h3>
                <p class="mt-1 text-sm text-slate-500">Application counts reflect all current application statuses.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Project Name</th>
                            <th scope="col" class="px-5 py-3">Category</th>
                            <th scope="col" class="px-5 py-3">Project Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Donation Received</th>
                            <th scope="col" class="px-5 py-3 text-right">Assistance Applications</th>
                            <th scope="col" class="px-5 py-3 text-right">Approved Applications</th>
                            <th scope="col" class="px-5 py-3 text-right">Approved Assistance Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($projects as $project)
                            <tr class="hover:bg-slate-50/70">
                                <th scope="row" class="whitespace-nowrap px-5 py-3 font-medium text-slate-800">
                                    {{ $project['name'] }}
                                </th>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $project['category'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                        {{ $project['status'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">
                                    {{ $currency->format($project['donation_received'], 0) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($project['assistance_applications']) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($project['approved_applications']) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-emerald-800">
                                    {{ $currency->format($project['approved_assistance'], 0) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($projects->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">
                    {{ $projects->links('vendor.pagination.default') }}
                </div>
            @endif
        </section>
    @endunless
</section>
@endsection
