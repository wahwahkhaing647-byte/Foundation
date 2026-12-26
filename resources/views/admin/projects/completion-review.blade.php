@extends('layouts.app')

@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Project completion review')
@section('description', 'Review project activity and financial records before completion.')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route($routePrefix.'projects.show', [...$routeParameters, 'id' => $project->getKey()]) }}"
                class="text-sm font-semibold text-emerald-800 hover:text-emerald-950">
                &larr; Back to project
            </a>
            <p class="mt-3 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800">Completion review</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">{{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $project->project_code }} <span class="px-1 text-slate-300">·</span>
                {{ $project->category?->name ?? 'Uncategorized' }}
            </p>
        </div>
        <span class="inline-flex w-fit items-center rounded-full bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-800 ring-1 ring-amber-200">
            Ongoing · Completion review
        </span>
    </div>

    @if ($errors->any())
    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
        <p class="font-semibold">Project completion is blocked.</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <section class="surface-card p-4 sm:p-5" aria-labelledby="financial-summary-title">
        <div class="mb-4">
            <h2 id="financial-summary-title" class="text-lg font-semibold text-slate-950">Project financial summary</h2>
            <p class="mt-1 text-sm text-slate-600">Only verified Project Fund receipts are included. General Support and pending donations are excluded.</p>
        </div>
        <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl bg-slate-50 p-4">
                <dt class="text-sm text-slate-600">Verified Project Fund</dt>
                <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($fund_totals['income']) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <dt class="text-sm text-slate-600">Paid disbursements</dt>
                <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($fund_totals['paid_assistance']) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <dt class="text-sm text-slate-600">Approved but unpaid</dt>
                <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($fund_totals['awaiting_payment']) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <dt class="text-sm text-slate-600">Pending application requests</dt>
                <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($fund_totals['pending_assistance']) }}</dd>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <dt class="text-sm text-emerald-800">Available balance to record</dt>
                <dd class="mt-1 text-lg font-bold text-emerald-950">{{ $currency->format($fund_totals['available_balance']) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <dt class="text-sm text-slate-600">Disbursement status</dt>
                <dd class="mt-1 text-lg font-bold {{ $unresolved_disbursements_count === 0 ? 'text-emerald-800' : 'text-amber-800' }}">
                    {{ $unresolved_disbursements_count === 0 ? 'Resolved' : $unresolved_disbursements_count.' unresolved' }}
                </dd>
            </div>
        </dl>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <p class="rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-700">
                Pending applications: <strong>{{ $pending_applications_count }}</strong>
            </p>
            <p class="rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-700">
                Approved but unpaid applications: <strong>{{ $approved_unpaid_applications_count }}</strong>
            </p>
        </div>
    </section>

    <section class="surface-card p-4 sm:p-5" aria-labelledby="checklist-title">
        <h2 id="checklist-title" class="text-lg font-semibold text-slate-950">Completion checklist</h2>
        <p class="mt-1 text-sm text-slate-600">Every condition must pass before the project can be closed.</p>
        <ul class="mt-4 divide-y divide-slate-100">
            @foreach ($checklist as $item)
            <li class="flex gap-3 py-3">
                @if ($item['passes'])
                <span aria-label="Pass" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">✓</span>
                @else
                <span aria-label="Requires attention" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-800">!</span>
                @endif
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ $item['label'] }}</p>
                    <p class="mt-0.5 text-sm text-slate-600">{{ $item['detail'] }}</p>
                </div>
                <span class="ml-auto shrink-0 text-xs font-semibold {{ $item['passes'] ? 'text-emerald-700' : 'text-amber-700' }}">
                    {{ $item['passes'] ? 'Pass' : 'Requires attention' }}
                </span>
            </li>
            @endforeach
        </ul>
    </section>

    <form method="POST"
        action="{{ route($routePrefix.'projects.complete', [...$routeParameters, 'project' => $project->getKey()]) }}"
        class="surface-card space-y-4 p-4 sm:p-5">
        @csrf
        <h2 class="text-lg font-semibold text-slate-950">Admin confirmation</h2>
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" name="activities_finished" value="1" required @checked(old('activities_finished'))
                class="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
            <span>I confirm that this project’s activities have finished.</span>
        </label>
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" name="financial_records_checked" value="1" required @checked(old('financial_records_checked'))
                class="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
            <span>I have checked the project’s financial records and fund totals.</span>
        </label>
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" name="confirm_completion" value="1" required @checked(old('confirm_completion'))
                class="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
            <span>I explicitly confirm completion. The remaining balance will be recorded without being transferred.</span>
        </label>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <p class="max-w-2xl text-xs leading-5 text-slate-500">
                Closing the project prevents new donations and applications. Existing financial and application history is retained.
            </p>
            <button type="submit"
                @disabled($pending_applications_count > 0 || $approved_unpaid_applications_count > 0 || $unresolved_disbursements_count > 0)
                class="btn-primary min-h-10 px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50">
                Confirm project completion
            </button>
        </div>
    </form>
</div>
@endsection
