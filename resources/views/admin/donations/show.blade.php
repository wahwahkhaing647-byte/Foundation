@inject('currency', 'App\Services\CurrencyService')
@extends('layouts.app')
@php
$donation = $data;
$donationStatus = $donation->status?->key;
$paymentStatus = $donation->paymentRecord?->status?->key;
@endphp

@section('title', 'Donation ' . $donation->donation_code)
@section('description', 'Review donation submission details and decision history.')
@section('nav-back-url', route('role.donations.index', ['roleSlug' => request()->route('roleSlug')]))
@section('nav-back-label', 'Back to donations')
@section('content')
<x-crud.error-summary />

@if (session('status'))
<div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
    {{ session('status') }}
</div>
@endif

<div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-950">
    <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0" />
    <p><strong>Testing workflow only.</strong> Approving this record changes its status to Received; it does not verify a real-world payment.</p>
</div>

<div class="space-y-5">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Donation submission</p>
                <h2 class="mt-1 text-xl font-bold text-slate-950">{{ $donation->project?->name ?? 'Project unavailable'
                    }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $donation->user?->name ?? 'Donor unavailable' }} · {{
                    $donation->user?->email }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-donations.status-badge
                    :status="$donationStatus"
                    :label="$donation->status?->label ?? $donation->status?->value ?? 'Unknown'"
                />
                @if ($donation->paymentRecord)
                <x-donations.status-badge
                    type="payment"
                    :status="$paymentStatus"
                    :label="$donation->paymentRecord->status_label"
                />
                @endif
            </div>
        </div>

        <dl class="grid gap-x-8 gap-y-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Donation code</dt>
                <dd class="mt-1 font-mono text-sm font-medium text-slate-800">{{ $donation->donation_code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Amount</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $currency->format($donation->amount) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Submitted</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $donation->donated_at?->format('M j, Y g:i A') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Payment method</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $donation->paymentRecord?->method_label ?? 'Not recorded' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Transaction reference</dt>
                <dd class="mt-1 break-all font-mono text-sm text-slate-800">{{
                    $donation->paymentRecord?->transaction_reference ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Latest review</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    @if ($donation->reviewed_at)
                    {{ $donation->reviewer?->name ?? 'Administrator' }} · {{ $donation->reviewed_at->format('M j, Y g:i
                    A') }}
                    @else
                    Not reviewed
                    @endif
                </dd>
            </div>
        </dl>

        @if ($donation->review_note)
        <div @class([ 'mx-5 mb-5 rounded-xl border p-4 sm:mx-6 sm:mb-6' , 'border-rose-200 bg-rose-50'=> $donationStatus
            === 'rejected',
            'border-emerald-200 bg-emerald-50' => $donationStatus === 'received',
            ])>
            <p @class([ 'text-xs font-bold uppercase tracking-wide' , 'text-rose-800'=> $donationStatus === 'rejected',
                'text-emerald-800' => $donationStatus === 'received',
                ])>{{ $donationStatus === 'rejected' ? 'Rejection reason' : 'Approval note' }}</p>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-800">{{ $donation->review_note }}</p>
        </div>
        @endif
    </section>

    @if ($donation->paymentRecord?->media?->isNotEmpty())
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-bold text-slate-900">Payment screenshots</h2>
        <p class="mt-1 text-sm text-slate-500">Previously submitted files are retained when a rejected donation is
            resubmitted.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($donation->paymentRecord->media->sortByDesc('id') as $proof)
            <div class="rounded-xl border border-slate-200 p-3">
                <span
                    class="mb-2 inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                    {{ $loop->first ? 'Newest upload' : 'Earlier upload' }}
                </span>
                <p class="mb-2 truncate text-xs font-medium text-slate-600" title="{{ $proof->original_filename }}">
                    {{ $proof->original_filename }}
                </p>
                @php($proofDataUri = $proof->inlineDataUri())
                @if ($proofDataUri)
                <a href="{{ $proofDataUri }}" target="_blank" rel="noopener" class="block">
                    <img src="{{ $proofDataUri }}" alt="Payment proof for {{ $donation->donation_code }}"
                        class="h-52 w-full rounded-lg bg-slate-50 object-contain">
                </a>
                @else
                <p class="flex h-52 items-center justify-center rounded-lg bg-slate-50 text-sm text-slate-500">Preview
                    unavailable</p>
                @endif
                <p class="mt-2 text-xs text-slate-500">{{ $proof->uploaded_at ?
                    \Illuminate\Support\Carbon::parse($proof->uploaded_at)->format('M j, Y g:i A') : 'Upload date
                    unavailable' }}</p>
            </div>
            @endforeach
        </div>
    </section>
    @else
    <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-5 text-sm text-slate-600 sm:p-6">
        No payment screenshot was submitted for this donation.
    </section>
    @endif

    @if ($donation->reviews->isNotEmpty())
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900">Review history</h2>
            <p class="mt-1 text-sm text-slate-500">Previous decisions are retained when the donor resubmits.</p>
        </div>
        <ol class="divide-y divide-slate-100">
            @foreach ($donation->reviews as $review)
            <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                <div>
                    <span @class([ 'inline-flex rounded-full px-3 py-1 text-xs font-semibold'
                        , 'bg-emerald-100 text-emerald-900'=> $review->decision ===
                        \App\Models\DonationReview::DECISION_APPROVED,
                        'bg-rose-100 text-rose-900' => $review->decision ===
                        \App\Models\DonationReview::DECISION_REJECTED,
                        ])>{{ $review->decision_label }}</span>
                    @if ($review->review_note)
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $review->review_note }}</p>
                    @endif
                    <p class="mt-1 text-xs text-slate-500">Reviewed by {{ $review->reviewer?->name ?? 'Administrator' }}
                    </p>
                </div>
                <time class="shrink-0 text-sm text-slate-500">{{ $review->reviewed_at?->format('M j, Y g:i A') }}</time>
            </li>
            @endforeach
        </ol>
    </section>
    @endif

    @can('manage donations')
    @if ($donationStatus === 'pending')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-bold text-slate-900">Review decision</h2>
        <p class="mt-1 text-sm text-slate-500">Choose whether to approve this test submission or return it to the donor
            with a reason.</p>
        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            <form method="POST"
                action="{{ route('role.donations.approve', ['roleSlug' => request()->route('roleSlug'), 'donation' => $donation]) }}"
                class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                @csrf
                @method('PATCH')
                <label for="approve-review-note" class="block text-sm font-semibold text-slate-800">Approval note <span
                        class="font-normal text-slate-500">(optional)</span></label>
                <textarea id="approve-review-note" name="review_note" rows="3" maxlength="2000"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15">{{ old('review_note') }}</textarea>
                <button type="submit"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    Approve and mark received
                </button>
            </form>

            <form method="POST"
                action="{{ route('role.donations.reject', ['roleSlug' => request()->route('roleSlug'), 'donation' => $donation]) }}"
                class="space-y-3 rounded-xl border border-rose-200 bg-rose-50/50 p-4">
                @csrf
                @method('PATCH')
                <label for="reject-review-note" class="block text-sm font-semibold text-slate-800">Rejection reason
                    <span class="text-rose-700">*</span></label>
                <textarea id="reject-review-note" name="review_note" rows="3" minlength="5" maxlength="2000" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-rose-600 focus:ring-2 focus:ring-rose-600/15">{{ old('review_note') }}</textarea>
                @error('review_note')
                <p class="text-sm text-rose-700">{{ $message }}</p>
                @enderror
                <button type="submit"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-rose-300 bg-white px-4 text-sm font-semibold text-rose-800 transition hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2">
                    Reject and return to donor
                </button>
            </form>
        </div>
    </section>
    @endif
    @endcan
</div>
@endsection