@extends('layouts.public')

@section('title', 'Resubmit donation')
@section('content')
    <section class="min-h-[50vh] bg-[#f5f8f6] px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-5xl">
            <a href="{{ route('donations.mine') }}" class="inline-flex items-center gap-2 text-sm font-medium text-emerald-800 hover:underline">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to my donations
            </a>

            <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Donation {{ $donation->donation_code }}</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950">Update and resubmit</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Update the amount or payment details, then send this donation back for admin review.
                </p>
            </div>

            @if ($donation->review_note)
                <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-5" role="status">
                    <p class="text-xs font-bold uppercase tracking-wide text-rose-800">Reason for rejection</p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-rose-950">{{ $donation->review_note }}</p>
                    <p class="mt-3 text-xs text-rose-800">
                        Reviewed by {{ $donation->reviewer?->name ?? 'Administrator' }}
                        @if ($donation->reviewed_at)
                            · {{ $donation->reviewed_at->format('M j, Y g:i A') }}
                        @endif
                    </p>
                </div>
            @endif

            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-6 text-amber-950">
                Testing workflow only. Submitting or approving this donation does not verify a real-world payment.
            </div>

            <div class="mt-5">
                <x-donations.form :project="$donation->project" :show-trigger="false" :auto-open="true" :donation="$donation" />
            </div>
        </div>
    </section>
@endsection
