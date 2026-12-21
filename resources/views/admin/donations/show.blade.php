@inject('currency', 'App\Services\CurrencyService')
@extends('layouts.app')
@php
    $donation = $data;
    $donationStatus = $donation->status?->key;
@endphp

@section('title', 'Donation ' . $donation->donation_code)
@section('description', 'View donation details and read-only payment history.')
@section('nav-back-url', route('role.donations.index', ['roleSlug' => request()->route('roleSlug')]))
@section('nav-back-label', 'Back to donations')
@section('content')
<x-crud.error-summary />

@if (session('status'))
    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
        {{ session('status') }}
    </div>
@endif

@php($latestPayment = $donation->payments->sortByDesc('id')->first())

<div class="space-y-5">
    <section class="rounded-2xl border border-slate-200/90 bg-white px-5 py-5 shadow-[0_8px_24px_rgba(15,23,42,0.04)] sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#173f37] text-lg font-extrabold text-white">
                    {{ strtoupper(substr($donation->user?->name ?: 'D', 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                        <span>Donation</span>
                        <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="layers" class="h-3.5 w-3.5 text-emerald-600" />
                            {{ $donation->project?->name ?? 'Project unavailable' }}
                        </span>
                    </div>
                    <h2 class="mt-1 truncate text-xl font-extrabold text-slate-950 sm:text-2xl">
                        {{ $donation->project?->name ?? 'Project unavailable' }}
                    </h2>
                    <p class="mt-1.5 text-sm text-slate-500">
                        {{ $donation->user?->name ?? 'Donor unavailable' }}
                        <span class="mx-1 text-slate-300">·</span>
                        {{ $donation->user?->email }}
                    </p>
                </div>
            </div>
            <x-donations.status-badge
                :status="$donationStatus === 'received' ? 'received' : 'pending'"
                :label="$donationStatus === 'received' ? ($donation->status?->label ?? $donation->status?->value ?? 'Received') : 'Pending'"
            />
        </div>

        <dl class="mt-5 grid overflow-hidden rounded-2xl border border-slate-200 sm:grid-cols-3">
            <div class="px-5 py-4">
                <dt class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400">Donation code</dt>
                <dd class="mt-2 flex items-center gap-2">
                    <span class="font-mono text-sm font-extrabold text-slate-800">{{ $donation->donation_code }}</span>
                    <button type="button"
                        @click="navigator.clipboard.writeText('{{ $donation->donation_code }}')"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 text-slate-400 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                        title="Copy donation code" aria-label="Copy donation code">
                        <x-icon name="file-text" class="h-3.5 w-3.5" />
                    </button>
                </dd>
            </div>
            <div class="border-t border-slate-200 px-5 py-4 sm:border-l sm:border-t-0">
                <dt class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400">Full donation amount</dt>
                <dd class="mt-2 text-lg font-extrabold text-slate-950">{{ $currency->format($donation->amount) }}</dd>
            </div>
            <div class="border-t border-slate-200 px-5 py-4 sm:border-l sm:border-t-0">
                <dt class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400">Submitted</dt>
                <dd class="mt-2 text-sm font-extrabold text-slate-800">{{ $donation->donated_at?->format('M j, Y g:i A') ?? '—' }}</dd>
            </div>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_8px_24px_rgba(15,23,42,0.04)] sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-950">Payment summary</h2>
                <p class="mt-1 text-sm text-slate-500">Rejected attempts remain in the history and are not counted as received income.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                {{ $donationStatus === 'received' ? 'Received' : 'Pending' }}
            </span>
        </div>
        <dl class="mt-4 grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                <dt class="text-xs font-semibold text-slate-500">Total donation amount</dt>
                <dd class="mt-1 text-lg font-extrabold text-slate-950">{{ $currency->format($donation->amount) }}</dd>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                <dt class="text-xs font-semibold text-emerald-800">Verified payment amount</dt>
                <dd class="mt-1 text-lg font-extrabold text-emerald-900">{{ $currency->format($verifiedAmount) }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                <dt class="text-xs font-semibold text-slate-500">Overall donation status</dt>
                <dd class="mt-1 text-lg font-extrabold text-slate-950">{{ $donationStatus === 'received' ? 'Received' : 'Pending' }}</dd>
            </div>
        </dl>
    </section>

    <div class="grid items-start gap-5" style="grid-template-columns: minmax(0, 2fr) minmax(300px, 0.78fr);">
        <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-[0_8px_24px_rgba(15,23,42,0.04)]">
            <div class="flex items-start justify-between gap-4 px-5 py-5 sm:px-6">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-950">Payment attempts</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-500">Inspect submitted transaction details and uploaded payment receipts.</p>
                </div>
                <span class="shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-center text-xs font-bold leading-4 text-slate-700">
                    {{ $donation->payments->count() }} Attempt{{ $donation->payments->count() === 1 ? '' : 's' }}<br>Recorded
                </span>
            </div>

            <div class="mx-5 mb-5 flex items-start gap-2.5 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3 text-sm font-semibold text-sky-800 sm:mx-6">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>Each attempt must pay the full donation amount. Only one verified attempt counts as income.</span>
            </div>

            @forelse ($donation->payments->sortBy([['created_at', 'asc'], ['id', 'asc']]) as $payment)
                <article class="border-t border-slate-100 px-5 py-5 sm:px-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#176fca] text-sm font-extrabold text-white shadow-sm">
                                <x-icon name="shield" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="font-extrabold text-slate-950">Payment PAY-{{ $payment->id }} <span class="text-slate-300">·</span> {{ $payment->method_label }}</h3>
                                <p class="mt-1 text-xs text-slate-500">Submitted {{ $payment->created_at?->format('M j, Y g:i A') ?? '—' }}</p>
                            </div>
                        </div>
                        <x-donations.status-badge
                            type="payment"
                            :status="$payment->status?->key"
                            :label="$payment->status_label"
                        />
                    </div>

                    <dl class="mt-5 grid gap-3 rounded-2xl border border-slate-200 bg-slate-50/40 p-3 sm:grid-cols-3">
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Amount</dt>
                            <dd class="mt-2 text-sm font-extrabold text-slate-950">{{ $currency->format($payment->amount) }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Reference</dt>
                            <dd class="mt-2 flex items-center gap-2">
                                <span class="min-w-0 truncate font-mono text-sm font-extrabold text-slate-800">{{ $payment->transaction_reference ?: '—' }}</span>
                                @if ($payment->transaction_reference)
                                    <button type="button" @click="navigator.clipboard.writeText('{{ $payment->transaction_reference }}')"
                                        class="shrink-0 text-slate-400 hover:text-emerald-700" title="Copy reference" aria-label="Copy reference">
                                        <x-icon name="file-text" class="h-4 w-4" />
                                    </button>
                                @endif
                            </dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Submitted</dt>
                            <dd class="mt-2 text-sm font-extrabold leading-5 text-slate-800">{{ $payment->created_at?->format('M j, Y') ?? '—' }}<br>{{ $payment->created_at?->format('g:i A') ?? '' }}</dd>
                        </div>
                    </dl>

                    @if ($payment->media->isNotEmpty())
                        <div class="mt-5">
                            <p class="mb-3 flex items-center gap-2 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                <x-icon name="file-text" class="h-4 w-4" />
                                Uploaded payment evidence ({{ $payment->media->count() }} files)
                                <span class="normal-case tracking-normal text-slate-400">· Click any image to inspect &amp; zoom</span>
                            </p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($payment->media->sortByDesc('id') as $proof)
                                    @php($proofDataUri = $proof->inlineDataUri())
                                    <div class="overflow-hidden rounded-xl border border-slate-200 p-3">
                                        <div class="mb-2 flex items-center justify-between gap-3">
                                            <p class="truncate text-xs font-bold text-slate-600" title="{{ $proof->original_filename }}">{{ $proof->original_filename }}</p>
                                            @if ($proofDataUri)
                                                <a href="{{ $proofDataUri }}" target="_blank" rel="noopener"
                                                    class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-slate-600 hover:text-emerald-700">
                                                    <x-icon name="search" class="h-3.5 w-3.5" /> Inspect
                                                </a>
                                            @endif
                                        </div>
                                        @if ($proofDataUri)
                                            <a href="{{ $proofDataUri }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg bg-slate-50">
                                                <img src="{{ $proofDataUri }}" alt="Payment proof for {{ $donation->donation_code }}"
                                                    class="h-36 w-full object-contain transition duration-300 hover:scale-[1.02]">
                                            </a>
                                        @else
                                            <p class="flex h-36 items-center justify-center rounded-lg bg-slate-50 text-sm text-slate-500">Preview unavailable</p>
                                        @endif
                                        <p class="mt-2 text-[11px] text-slate-400">
                                            Uploaded {{ $proof->uploaded_at ? \Illuminate\Support\Carbon::parse($proof->uploaded_at)->format('M j, Y g:i A') : 'date unavailable' }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif ($payment->method !== \App\Models\DonationPayment::METHOD_CASH)
                        <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">No payment proof is attached to this attempt.</p>
                    @endif

                    @if ($payment->verified_at)
                        <p class="mt-4 text-sm font-semibold text-emerald-800">
                            Verified {{ $payment->verified_at->format('M j, Y g:i A') }}
                            @if ($payment->verifier) by {{ $payment->verifier->name }} @endif
                        </p>
                    @endif
                    @php($paymentReview = $donation->reviews->firstWhere('donation_payment_id', $payment->id))
                    @if ($paymentReview)
                        <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-xs font-bold text-slate-700">
                                {{ $paymentReview->decision_label }} · {{ $paymentReview->reviewed_at?->format('M j, Y g:i A') ?? 'Date unavailable' }}
                                @if ($paymentReview->reviewer) by {{ $paymentReview->reviewer->name }} @endif
                            </p>
                            @if ($paymentReview->review_note)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $paymentReview->review_note }}</p>
                            @endif
                        </div>
                    @endif
                    @can('verify payments')
                        @if (in_array($payment->status?->key, ['submitted', 'awaiting_collection'], true))
                            <a href="{{ route('role.donations.payments.review', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment->id]) }}"
                                class="mt-4 inline-flex min-h-9 items-center gap-2 rounded-lg border border-emerald-200 px-3 text-xs font-bold text-emerald-800 hover:bg-emerald-50">
                                Open payment review <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                            </a>
                        @endif
                    @endcan
                </article>
            @empty
                <p class="border-t border-slate-100 px-6 py-10 text-center text-sm text-slate-500">No payment attempts have been submitted.</p>
            @endforelse
        </section>

        <aside class="space-y-5">
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_8px_24px_rgba(15,23,42,0.04)]">
                <h2 class="text-base font-extrabold text-slate-950">Payment history</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Payment attempts on this page are read-only. Decisions are made from the dedicated payment review workflow.</p>
                @if ($latestPayment && in_array($latestPayment->status?->key, ['submitted', 'awaiting_collection'], true))
                    @can('verify payments')
                        <a href="{{ route('role.donations.payments.review', ['roleSlug' => request()->route('roleSlug'), 'payment' => $latestPayment->id]) }}"
                            class="mt-4 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-bold text-white hover:bg-emerald-800">
                            Review latest payment <x-icon name="arrow-up-right" class="h-4 w-4" />
                        </a>
                    @endcan
                @endif
            </section>

            @if ($donation->reviews->isNotEmpty())
                <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-[0_8px_24px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-950">Review history</h2>
                            <p class="mt-1 text-xs text-slate-500">Previous payment decisions are retained.</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $donation->reviews->count() }} {{ \Illuminate\Support\Str::plural('entry', $donation->reviews->count()) }}</span>
                    </div>
                    <ol class="mt-4 space-y-3">
                        @foreach ($donation->reviews as $review)
                            <li class="relative rounded-xl border border-slate-200 px-4 py-3.5 pl-5">
                                <span @class([
                                    'absolute -left-1 top-5 h-2.5 w-2.5 rounded-full ring-4 ring-white',
                                    'bg-rose-500' => $review->decision === \App\Models\DonationReview::DECISION_REJECTED,
                                    'bg-emerald-500' => $review->decision === \App\Models\DonationReview::DECISION_APPROVED,
                                ])></span>
                                <div class="flex items-start justify-between gap-3">
                                    <span @class([
                                        'rounded-md px-2.5 py-1 text-xs font-extrabold',
                                        'bg-rose-50 text-rose-700' => $review->decision === \App\Models\DonationReview::DECISION_REJECTED,
                                        'bg-emerald-50 text-emerald-700' => $review->decision === \App\Models\DonationReview::DECISION_APPROVED,
                                    ])>{{ $review->decision_label }}</span>
                                    <time class="text-right text-[11px] leading-4 text-slate-400">{{ $review->reviewed_at?->format('M j, Y') }}<br>{{ $review->reviewed_at?->format('g:i A') }}</time>
                                </div>
                                @if ($review->review_note)
                                    <p class="mt-3 text-sm font-semibold leading-5 text-slate-700">{{ $review->review_note }}</p>
                                @endif
                                <p class="mt-2 text-xs text-slate-400">Reviewed by {{ $review->reviewer?->name ?? 'Administrator' }}</p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
