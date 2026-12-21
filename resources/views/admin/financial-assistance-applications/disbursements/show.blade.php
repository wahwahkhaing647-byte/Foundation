@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@php
    $routePrefix = request()->routeIs('role.*') ? 'role.' : '';
    $routeParameters = $routePrefix
        ? ['roleSlug' => request()->route('roleSlug')]
        : [];
    $applicationReference = 'FA-'.($application->created_at?->format('Y') ?? now()->format('Y')).'-'.str_pad((string) $application->getKey(), 4, '0', STR_PAD_LEFT);
@endphp

@section('title', 'Disbursement Details')
@section('description', 'Review the approved assistance and record or verify its payout.')
@section('content')
<x-crud.error-summary />

<div class="mx-auto max-w-6xl space-y-5">
    <a href="{{ route($routePrefix.'financial-assistance-applications.disbursements.index', $routeParameters) }}"
        class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-emerald-800">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to disbursements
    </a>

    @if (session('success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('success') }}
        </div>
    @endif

    <header class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Assistance Payout</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950">{{ $applicationReference }}</h1>
            <p class="mt-1 text-sm text-slate-600">Approved {{ $application->reviewed_at?->format('M j, Y') ?? 'date unavailable' }}@if ($application->reviewer) by {{ $application->reviewer->name }}@endif</p>
        </div>
        @if ($application->disbursement?->disbursed_at)
            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-bold text-emerald-800">
                <x-icon name="check-circle" class="h-4 w-4" /> Paid
            </span>
        @elseif ($application->approved_amount === null)
            <span class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1.5 text-sm font-bold text-rose-800">
                Payout Blocked
            </span>
        @else
            <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-bold text-amber-900">
                <x-icon name="clock-3" class="h-4 w-4" /> Awaiting Payment
            </span>
        @endif
    </header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.8fr)]">
        <div class="space-y-5">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800"><x-icon name="users-round" class="h-4 w-4" /></span>
                    <div>
                        <h2 class="font-bold text-slate-950">Beneficiary and approved assistance</h2>
                        <p class="text-xs text-slate-500">The reviewed application associated with this payout</p>
                    </div>
                </div>
                <dl class="mt-5 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Beneficiary</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $application->user?->name ?? 'Beneficiary unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Contact phone</dt>
                        <dd class="mt-1 text-sm text-slate-800">{{ $application->contact_phone ?: 'Not provided' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Project</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $application->project?->name ?? 'Project unavailable' }}</dd>
                        @if ($application->project?->project_code)
                            <dd class="mt-0.5 font-mono text-xs text-slate-500">{{ $application->project->project_code }}</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Application</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-800">{{ $applicationReference }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Requested amount</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-800">{{ $currency->format($application->requested_amount) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Approved amount</dt>
                        <dd class="mt-1 text-lg font-extrabold tabular-nums text-emerald-900">
                            @if ($application->approved_amount !== null)
                                {{ $currency->format($application->approved_amount) }}
                            @else
                                <span class="text-rose-700">Amount not recorded</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-700"><x-icon name="activity" class="h-4 w-4" /></span>
                    <div>
                        <h2 class="font-bold text-slate-950">Payout history</h2>
                        <p class="text-xs text-slate-500">Recorded application, payment, and receipt events</p>
                    </div>
                </div>
                <ol class="mt-5 space-y-0">
                    <li class="relative flex gap-3 pb-5">
                        <span class="relative mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800"><x-icon name="check" class="h-3 w-3" /></span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Application approved</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $application->reviewed_at?->format('M j, Y g:i A') ?? 'Approval date unavailable' }}
                                @if ($application->reviewer) · {{ $application->reviewer->name }} @endif
                            </p>
                        </div>
                    </li>
                    @if ($application->disbursement?->disbursed_at)
                        <li class="relative flex gap-3 pb-5">
                            <span class="relative mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800"><x-icon name="check" class="h-3 w-3" /></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-900">Payout recorded</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $application->disbursement->disbursed_at->format('M j, Y g:i A') }}
                                    @if ($application->disbursement->disburser) · {{ $application->disbursement->disburser->name }} @endif
                                </p>
                            </div>
                        </li>
                    @elseif ($application->approved_amount === null)
                        <li class="relative flex gap-3 pb-5">
                            <span class="relative mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-800"><x-icon name="x" class="h-3 w-3" /></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-900">Payout blocked</p>
                                <p class="mt-0.5 text-xs text-slate-500">An approved amount must be recorded before payment.</p>
                            </div>
                        </li>
                    @else
                        <li class="relative flex gap-3 pb-5">
                            <span class="relative mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800"><x-icon name="clock-3" class="h-3 w-3" /></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-900">Awaiting payout</p>
                                <p class="mt-0.5 text-xs text-slate-500">The approved amount remains reserved, not disbursed.</p>
                            </div>
                        </li>
                    @endif
                    @if ($application->disbursement?->received_at)
                        <li class="relative flex gap-3">
                            <span class="relative mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800"><x-icon name="check" class="h-3 w-3" /></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-900">Receipt confirmed by beneficiary</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $application->disbursement->received_at->format('M j, Y g:i A') }}</p>
                            </div>
                        </li>
                    @elseif ($application->disbursement?->disbursed_at)
                        <li class="flex gap-3">
                            <span class="relative mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500"><x-icon name="clock-3" class="h-3 w-3" /></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-700">Receipt confirmation pending</p>
                                <p class="mt-0.5 text-xs text-slate-500">The beneficiary has not yet confirmed receipt.</p>
                            </div>
                        </li>
                    @endif
                </ol>
            </section>
        </div>

        <div class="space-y-5">
            <x-assistance-payout-panel
                :application="$application"
                :admin="true"
                :route-prefix="$routePrefix"
                :route-parameters="$routeParameters"
                :currency="$currency" />

            @can('review assistance applications')
                <a href="{{ route($routePrefix.'financial-assistance-applications.show', $routeParameters + ['id' => $application->getKey()]) }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    <x-icon name="file-text" class="h-4 w-4" /> View application review record
                </a>
            @endcan
        </div>
    </div>
</div>
@endsection
