@extends('layouts.public')

@section('title', 'Donation details')
@section('description', 'Review your donation and payment history.')
@section('content')
@inject('currency', 'App\Services\CurrencyService')

@php
    $paymentAttempts = $donation->payments->sortByDesc('id');
    $latestPayment = $paymentAttempts->first();
    $paymentStatus = $latestPayment?->status?->key;
    $paymentLabel = $latestPayment?->status_label
        ?? $donation->status?->label
        ?? $donation->status?->value
        ?? 'Pending';
    $canDownloadCertificate = $donation->status?->key === 'received'
        && $donation->certificate !== null;
@endphp

<section class="min-h-[70vh] bg-slate-50 py-6 sm:py-9">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('donations.mine') }}" class="font-medium transition hover:text-emerald-800">My donations</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700">Donation details</span>
        </nav>

        <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800 sm:h-14 sm:w-14">
                        <x-icon name="heart-handshake" class="h-7 w-7" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">
                            Donation {{ $donation->donation_code }}
                        </p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">
                            {{ $donation->project?->name ?? 'Project unavailable' }}
                        </h1>
                        <p class="mt-2 text-sm text-slate-600">
                            Donated {{ $donation->donated_at?->format('M j, Y \\a\\t g:i A') ?? 'Date unavailable' }}
                        </p>
                    </div>
                </div>

                @if ($latestPayment)
                    <x-donations.status-badge type="payment" :status="$paymentStatus" :label="$paymentLabel" class="px-3.5 py-2 text-sm" />
                @else
                    <x-donations.status-badge :status="$donation->status?->key" :label="$paymentLabel" class="px-3.5 py-2 text-sm" />
                @endif
            </div>
        </header>

        <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <div class="space-y-5">
                <section aria-labelledby="donation-summary-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <h2 id="donation-summary-heading" class="border-b border-slate-100 px-5 py-4 text-base font-bold text-slate-950 sm:px-6">
                        Donation summary
                    </h2>
                    <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 sm:p-6">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Donation amount</dt>
                            <dd class="mt-1 text-lg font-bold tabular-nums text-slate-950">{{ $currency->format($donation->amount) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Donation status</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">
                                {{ $donation->status?->label ?? $donation->status?->value ?? 'Unknown' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Project</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $donation->project?->name ?? 'Project unavailable' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Donation reference</dt>
                            <dd class="mt-1 break-all font-mono text-sm font-semibold text-slate-800">{{ $donation->donation_code }}</dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="payment-history-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h2 id="payment-history-heading" class="text-base font-bold text-slate-950">Payment history</h2>
                        <p class="mt-1 text-sm text-slate-600">Payment submissions and their latest review status.</p>
                    </div>

                    @if ($paymentAttempts->isNotEmpty())
                        <ol class="divide-y divide-slate-100">
                            @foreach ($paymentAttempts as $payment)
                                <li class="p-5 sm:px-6">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-bold text-slate-900">
                                                Payment attempt {{ $paymentAttempts->count() - $loop->index }}
                                            </p>
                                            <p class="mt-1 text-sm text-slate-600">
                                                {{ $payment->method_label }} · {{ $currency->format($payment->amount) }}
                                            </p>
                                        </div>
                                        <x-donations.status-badge type="payment" :status="$payment->status?->key" :label="$payment->status_label" />
                                    </div>

                                    <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                                        <div>
                                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Submitted</dt>
                                            <dd class="mt-1 text-slate-700">{{ $payment->created_at?->format('M j, Y \\a\\t g:i A') ?? 'Date unavailable' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Transaction reference</dt>
                                            <dd class="mt-1 break-all text-slate-700">{{ $payment->transaction_reference ?: 'Not provided' }}</dd>
                                        </div>
                                        @if ($payment->verified_at)
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Reviewed</dt>
                                                <dd class="mt-1 text-slate-700">{{ $payment->verified_at->format('M j, Y \\a\\t g:i A') }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Reviewed by</dt>
                                                <dd class="mt-1 text-slate-700">{{ $payment->verifier?->name ?? 'Administrator' }}</dd>
                                            </div>
                                        @endif
                                    </dl>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="px-5 py-6 text-sm text-slate-600 sm:px-6">No payment attempts have been recorded.</p>
                    @endif
                </section>

                @if ($donation->reviews->isNotEmpty())
                    <section aria-labelledby="review-history-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <h2 id="review-history-heading" class="border-b border-slate-100 px-5 py-4 text-base font-bold text-slate-950 sm:px-6">
                            Review updates
                        </h2>
                        <ol class="divide-y divide-slate-100">
                            @foreach ($donation->reviews as $review)
                                <li class="px-5 py-4 sm:px-6">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-slate-900">{{ $review->decision_label }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $review->reviewer?->name ?? 'Administrator' }}
                                            @if ($review->reviewed_at)
                                                · {{ $review->reviewed_at->format('M j, Y \\a\\t g:i A') }}
                                            @endif
                                        </p>
                                    </div>
                                    @if ($review->review_note)
                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $review->review_note }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @elseif ($donation->review_note)
                    <section aria-labelledby="review-note-heading" class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                        <h2 id="review-note-heading" class="text-sm font-bold text-amber-950">Review note</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-900">{{ $donation->review_note }}</p>
                    </section>
                @endif
            </div>

            <aside class="space-y-4">
                <section aria-labelledby="donation-actions-heading" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 id="donation-actions-heading" class="text-base font-bold text-slate-950">Donation actions</h2>
                    @if ($canDownloadCertificate)
                        <p class="mt-3 text-sm leading-6 text-slate-600">
                            Your verified certificate is ready to download.
                        </p>
                        @if ($donation->certificate?->certificate_number)
                            <p class="mt-2 text-xs text-slate-500">Certificate {{ $donation->certificate->certificate_number }}</p>
                        @endif
                        <a href="{{ route('donations.certificate', $donation) }}"
                            class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                            <x-icon name="download" class="h-4 w-4" />
                            Download PDF certificate
                        </a>
                    @else
                        <p class="mt-3 text-sm leading-6 text-slate-600">
                            Your PDF certificate will be available here after the donation is verified.
                        </p>
                    @endif

                    @can('resubmit', $donation)
                        <a href="{{ route('donations.resubmit.create', $donation) }}"
                            class="mt-3 inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-emerald-800 px-4 py-2 text-sm font-semibold text-emerald-900 transition hover:bg-emerald-50">
                            Update and resubmit
                        </a>
                    @endcan
                </section>
            </aside>
        </div>

        <section aria-labelledby="donation-allocation-heading" class="mt-5 overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-100 bg-emerald-50/70 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <x-icon name="coins" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="donation-allocation-heading" class="text-base font-bold text-slate-950">
                            Donation allocation &amp; fund usage
                        </h2>
                        <p class="mt-0.5 text-sm text-slate-600">See how this contribution supports the project and foundation operations.</p>
                    </div>
                </div>
                @if ($allocation)
                    <span @class([
                        'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold',
                        'bg-emerald-100 text-emerald-800' => $allocation['is_finalized'],
                        'bg-amber-100 text-amber-900' => ! $allocation['is_finalized'],
                    ])>
                        <x-icon name="shield" class="h-4 w-4" />
                        {{ $allocation['is_finalized'] ? 'Verified allocation' : 'Estimated allocation' }}
                    </span>
                @endif
            </header>

            @if ($allocation)
                <div class="grid gap-4 p-5 sm:p-6 lg:grid-cols-2">
                    <section aria-label="Allocation summary" class="rounded-xl bg-emerald-50 p-4 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Your total donation</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums tracking-tight text-slate-950">
                            {{ $currency->format($allocation['total_amount']) }}
                        </p>

                        <div role="img"
                            aria-label="Project Fund {{ $allocation['project_fund_percentage'] }} percent; General Support {{ $allocation['general_support_percentage'] }} percent"
                            class="mt-4 flex h-3 overflow-hidden rounded-full bg-amber-400">
                            <span class="h-full bg-emerald-600"
                                style="width: {{ $allocation['project_fund_percentage'] }}%;"></span>
                        </div>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <dt class="flex items-center gap-2 font-medium text-slate-700">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-600"></span>
                                    Project Fund — {{ $allocation['project_fund_percentage'] }}%
                                </dt>
                                <dd class="font-bold tabular-nums text-slate-900">
                                    {{ $currency->format($allocation['project_fund_amount']) }}
                                </dd>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <dt class="flex items-center gap-2 font-medium text-slate-700">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500"></span>
                                    General Support — {{ $allocation['general_support_percentage'] }}%
                                </dt>
                                <dd class="font-bold tabular-nums text-slate-900">
                                    {{ $currency->format($allocation['general_support_amount']) }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section aria-labelledby="allocation-uses-heading">
                        <h3 id="allocation-uses-heading" class="mb-3 text-sm font-bold text-slate-900">
                            How these funds support our work
                        </h3>
                        <div class="space-y-2">
                            <article class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                    <x-icon name="layers" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-sm font-bold text-emerald-900">Project Fund</h4>
                                    <p class="mt-0.5 text-xs leading-5 text-slate-600">
                                        Supports the selected project, including its planned activities and financial assistance.
                                    </p>
                                </div>
                                <p class="shrink-0 text-right text-sm font-bold tabular-nums text-slate-900">
                                    {{ $currency->format($allocation['project_fund_amount']) }}
                                    <span class="block text-xs font-medium text-slate-600">({{ $allocation['project_fund_percentage'] }}%)</span>
                                </p>
                            </article>
                            <article class="flex items-center gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                    <x-icon name="shield" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-sm font-bold text-amber-900">General Support</h4>
                                    <p class="mt-0.5 text-xs leading-5 text-slate-600">
                                        Helps maintain essential foundation operations, technology, and organizational sustainability.
                                    </p>
                                </div>
                                <p class="shrink-0 text-right text-sm font-bold tabular-nums text-slate-900">
                                    {{ $currency->format($allocation['general_support_amount']) }}
                                    <span class="block text-xs font-medium text-slate-600">({{ $allocation['general_support_percentage'] }}%)</span>
                                </p>
                            </article>
                        </div>
                    </section>
                </div>

                @if ($allocation['is_historical'])
                    <p class="border-t border-slate-100 px-5 py-3 text-xs leading-5 text-slate-600 sm:px-6">
                        This verified donation predates allocation tracking and is recorded as Project Fund income.
                    </p>
                @elseif (! $allocation['is_finalized'])
                    <p class="border-t border-slate-100 px-5 py-3 text-xs leading-5 text-slate-600 sm:px-6">
                        This is an estimate based on the percentage selected for this donation. The final allocation is recorded after payment verification.
                    </p>
                @else
                    <p class="flex items-center justify-center gap-2 border-t border-slate-100 px-5 py-3 text-center text-sm font-semibold text-emerald-700 sm:px-6">
                        <x-icon name="shield" class="h-4 w-4 shrink-0" />
                        Your contribution is handled with transparency and accountability.
                    </p>
                @endif
            @else
                <p class="px-5 py-6 text-sm leading-6 text-slate-600 sm:px-6">
                    @if ($paymentStatus === 'rejected')
                        No funds were allocated because this payment was not approved.
                    @else
                        Allocation details will be available after a payment is submitted and reviewed.
                    @endif
                </p>
            @endif
        </section>
    </div>
</section>
@endsection
