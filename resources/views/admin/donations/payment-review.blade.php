@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@php
    $donation = $payment->donation;
    $paymentStatus = $payment->status?->key;
    $isPending = in_array($paymentStatus, ['submitted', 'awaiting_collection'], true);
    $reviews = $donation?->reviews ?? collect();
@endphp

@section('title', 'Payment PAY-' . $payment->id)
@section('description', 'Review a manual donation payment attempt.')
@section('nav-back-url', route('role.donations.payments.verification', ['roleSlug' => request()->route('roleSlug')]))
@section('nav-back-label', 'Back to payment verification')
@section('content')
<x-crud.error-summary />

@if (session('status'))
    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
@endif

<div class="mx-auto max-w-5xl space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Payment attempt PAY-{{ $payment->id }}</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950">Payment review</h1>
            <p class="mt-1 text-sm text-slate-600">Confirm the manual transfer details against the submitted proof.</p>
        </div>
        <x-donations.status-badge type="payment" :status="$paymentStatus" :label="$payment->status_label" />
    </header>

    <section class="grid gap-4 md:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="flex items-center gap-2 text-sm font-extrabold text-slate-900"><x-icon name="coins" class="h-4 w-4 text-emerald-700" /> Donation context</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Donation reference</dt><dd class="text-right font-mono font-bold text-slate-900">{{ $donation?->donation_code ?? 'Unavailable' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Donor</dt><dd class="text-right font-semibold text-slate-900">{{ $donation?->user?->name ?? 'Unavailable' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Project</dt><dd class="text-right font-semibold text-slate-900">{{ $donation?->project?->name ?? 'Unavailable' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Donation amount</dt><dd class="text-right font-bold text-slate-900">{{ $donation ? $currency->format($donation->amount) : '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Donation status</dt><dd class="text-right font-semibold text-slate-900">{{ $donation?->status?->label ?? $donation?->status?->value ?? 'Unknown' }}</dd></div>
            </dl>
            @if ($donation)
                <a href="{{ route('role.donations.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $donation->id]) }}"
                    class="mt-5 inline-flex items-center gap-1.5 text-sm font-bold text-emerald-800 hover:text-emerald-900">
                    View donation and payment history <x-icon name="arrow-up-right" class="h-4 w-4" />
                </a>
            @endif
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="flex items-center gap-2 text-sm font-extrabold text-slate-900"><x-icon name="file-text" class="h-4 w-4 text-emerald-700" /> Payment information</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Payment reference</dt><dd class="font-mono font-bold text-slate-900">PAY-{{ $payment->id }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Payment method</dt><dd class="font-semibold text-slate-900">{{ $payment->method_label }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Submitted amount</dt><dd class="font-bold text-slate-900">{{ $currency->format($payment->amount) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Transaction reference</dt><dd class="max-w-[65%] break-all text-right font-mono font-semibold text-slate-900">{{ $payment->transaction_reference ?: 'Not provided' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Submitted</dt><dd class="text-right font-semibold text-slate-900">{{ $payment->created_at?->format('M j, Y g:i A') ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Verified amount</dt><dd class="font-bold text-emerald-800">{{ $currency->format($verifiedAmount) }}</dd></div>
            </dl>
        </article>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="flex items-center gap-2 font-extrabold text-slate-950"><x-icon name="file-text" class="h-4 w-4 text-emerald-700" /> Payment proof</h2>
                <p class="mt-1 text-sm text-slate-500">Proof images are served from private storage for authorized reviewers only.</p>
            </div>
        </div>
        @php($proofs = $payment->media->sortBy('id'))
        @if ($proofs->isNotEmpty())
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach ($proofs as $proof)
                    @php($proofDataUri = $proof->inlineDataUri())
                    <figure class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <figcaption class="mb-2 flex items-center justify-between gap-3">
                            <span class="truncate text-xs font-semibold text-slate-700" title="{{ $proof->original_filename }}">{{ $proof->original_filename }}</span>
                            @if ($proofDataUri)
                                <a href="{{ $proofDataUri }}" target="_blank" rel="noopener" class="shrink-0 text-xs font-bold text-emerald-800 hover:underline">View full image</a>
                            @endif
                        </figcaption>
                        @if ($proofDataUri)
                            <a href="{{ $proofDataUri }}" target="_blank" rel="noopener" class="mx-auto block w-fit rounded-lg bg-white p-2">
                                <img src="{{ $proofDataUri }}" alt="Payment proof for PAY-{{ $payment->id }}" class="h-40 w-40 object-contain">
                            </a>
                        @else
                            <p class="flex min-h-40 items-center justify-center rounded-lg bg-white text-sm text-slate-500">Image preview unavailable.</p>
                        @endif
                    </figure>
                @endforeach
            </div>
        @else
            <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">No proof image is attached to this payment attempt.</p>
        @endif
    </section>

    @if ($isPending)
        <section class="grid gap-4 md:grid-cols-2">
            <form method="POST" action="{{ route('role.donations.payments.verify', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment->id]) }}"
                onsubmit="return confirm('Verify this payment? This will record the donation as received.')"
                class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                @csrf
                @method('PATCH')
                <h2 class="font-extrabold text-slate-950">Verify payment</h2>
                <p class="mt-1 text-sm text-slate-600">Verification is final and the donation can only have one verified payment.</p>
                <label class="mt-4 block text-xs font-bold text-slate-700" for="verify-note">Verification note <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="verify-note" name="review_note" rows="3" maxlength="2000"
                    class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-emerald-600 focus:ring-emerald-600/20">{{ old('review_note') }}</textarea>
                <button type="submit" class="mt-3 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-bold text-white hover:bg-emerald-800">
                    <x-icon name="check-circle" class="h-4 w-4" /> Verify Payment
                </button>
            </form>

            <form method="POST" action="{{ route('role.donations.payments.reject', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment->id]) }}"
                onsubmit="return confirm('Reject this payment attempt? A rejection reason is required.')"
                class="rounded-xl border border-rose-200 bg-white p-5 shadow-sm">
                @csrf
                @method('PATCH')
                <h2 class="font-extrabold text-slate-950">Reject payment</h2>
                <p class="mt-1 text-sm text-slate-600">The donation remains pending so the donor can submit another attempt.</p>
                <label class="mt-4 block text-xs font-bold text-slate-700" for="reject-note">Rejection reason <span class="text-rose-600">*</span></label>
                <textarea id="reject-note" name="review_note" rows="3" minlength="5" maxlength="2000" required
                    class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-rose-500 focus:ring-rose-500/20">{{ old('review_note') }}</textarea>
                <button type="submit" class="mt-3 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-rose-300 bg-white px-4 text-sm font-bold text-rose-700 hover:bg-rose-50">
                    <x-icon name="x" class="h-4 w-4" /> Reject Payment
                </button>
            </form>
        </section>
    @else
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-extrabold text-slate-950">Final decision</h2>
            <p class="mt-2 text-sm text-slate-600">
                {{ $payment->status_label }}
                @if ($payment->verified_at)
                    on {{ $payment->verified_at->format('M j, Y g:i A') }}@if ($payment->verifier) by {{ $payment->verifier->name }}@endif.
                @endif
                This payment cannot be reviewed again.
            </p>
            @if ($reviews->isNotEmpty())
                <ol class="mt-4 space-y-3">
                    @foreach ($reviews as $review)
                        @if ((int) $review->donation_payment_id === (int) $payment->id)
                            <li class="rounded-lg border border-slate-100 bg-slate-50 px-4 py-3">
                                <div class="flex flex-wrap justify-between gap-2 text-sm">
                                    <span class="font-bold text-slate-900">{{ $review->decision_label }} by {{ $review->reviewer?->name ?? 'Administrator' }}</span>
                                    <time class="text-xs text-slate-500">{{ $review->reviewed_at?->format('M j, Y g:i A') ?? '—' }}</time>
                                </div>
                                @if ($review->review_note)
                                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $review->review_note }}</p>
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ol>
            @endif
        </section>
    @endif
</div>
@endsection
