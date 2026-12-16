@inject('currency', 'App\Services\CurrencyService')
@extends('layouts.public')

@section('title', 'My donations')
@section('content')
<section class="bg-[#f5f8f6] py-8 sm:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Donor workspace</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">My donations</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">
                    Track your contributions, review feedback, and resubmissions.
                </p>
            </div>
            <a href="{{ route('public.projects.index') }}"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                Explore projects
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </header>

        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            Donations are added to fund income only after an administrator verifies a full payment.
        </div>

        @if (session('status'))
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 shadow-sm"
            role="status">
            <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" />
            <p>{{ session('status') }}</p>
        </div>
        @endif

        <div class="mt-8 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-slate-900">Donation history</h2>
                <p class="mt-1 text-sm text-slate-600">View your project contributions and verification progress.</p>
            </div>
            @if ($donations->total() > 0)
            <p class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">
                {{ number_format($donations->total()) }} {{ \Illuminate\Support\Str::plural('donation',
                $donations->total()) }}
            </p>
            @endif
        </div>

        @if ($donations->isNotEmpty())
        <div
            class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[82rem] text-left">
                    <caption class="sr-only">Your donation history, payment statuses, and review details</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-4 sm:px-6">Donation</th>
                            <th scope="col" class="px-4 py-4">Project</th>
                            <th scope="col" class="px-4 py-4 text-right">Amount</th>
                            <th scope="col" class="px-4 py-4">Payment method</th>
                            <th scope="col" class="px-4 py-4">Payment status</th>
                            <th scope="col" class="px-4 py-4">Donation status</th>
                            <th scope="col" class="px-4 py-4">Review details</th>
                            <th scope="col" class="px-5 py-4 sm:px-6">Date</th>
                            <th scope="col" class="px-4 py-4">Certificate</th>
                            <th scope="col" class="px-5 py-4 text-right sm:px-6">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($donations as $donation)
                        @php
                        $paymentAttempts = $donation->payments->sortByDesc('id');
                        $latestPayment = $paymentAttempts->first();
                        $paymentStatus = $latestPayment?->status?->key;
                        $donationStatus = $donation->status?->key;
                        @endphp
                        <tr class="transition hover:bg-emerald-50/40">
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <span class="font-mono text-xs font-semibold tracking-wide text-slate-700">{{
                                    $donation->donation_code }}</span>
                            </td>
                            <td class="max-w-56 px-4 py-4">
                                <span class="block truncate font-semibold text-slate-900">{{ $donation->project?->name
                                    ?? 'Project unavailable' }}</span>
                            </td>
                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm font-semibold tabular-nums text-slate-900">
                                {{ $currency->format($donation->amount) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">
                                {{ $latestPayment?->method_label ?? 'Not selected' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <x-donations.status-badge type="payment" :status="$paymentStatus"
                                    :label="$latestPayment?->status_label ?? '—'" />
                                @if ($paymentAttempts->count() > 1)
                                <details class="mt-2 text-xs">
                                    <summary class="cursor-pointer font-semibold text-emerald-800">
                                        {{ $paymentAttempts->count() }} payment attempts
                                    </summary>
                                    <ol class="mt-2 space-y-2">
                                        @foreach ($paymentAttempts as $attempt)
                                        <li class="text-slate-600">
                                            #{{ $attempt->id }} · {{ $attempt->method_label }} ·
                                            {{ $attempt->status_label }} · {{ $currency->format($attempt->amount) }}
                                        </li>
                                        @endforeach
                                    </ol>
                                </details>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <x-donations.status-badge :status="$donationStatus"
                                    :label="$donation->status?->label ?? $donation->status?->value ?? '—'" />
                            </td>
                            <td class="max-w-64 px-4 py-4">
                                @if ($donation->reviews->isNotEmpty())
                                <details class="min-w-40">
                                    <summary
                                        class="cursor-pointer text-sm font-semibold text-emerald-800 hover:text-emerald-900">
                                        View {{ $donation->reviews->count() }} {{
                                        \Illuminate\Support\Str::plural('review', $donation->reviews->count()) }}
                                    </summary>
                                    <ol class="mt-2 space-y-3">
                                        @foreach ($donation->reviews as $review)
                                        <li class="border-l-2 border-slate-200 pl-3">
                                            <p class="text-xs font-semibold text-slate-800">{{ $review->decision_label
                                                }}</p>
                                            @if ($review->review_note)
                                            <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">{{
                                                $review->review_note }}</p>
                                            @endif
                                            <p class="mt-1 text-[11px] text-slate-500">
                                                {{ $review->reviewer?->name ?? 'Administrator' }}
                                                @if ($review->reviewed_at)
                                                · {{ $review->reviewed_at->format('M j, Y') }}
                                                @endif
                                            </p>
                                        </li>
                                        @endforeach
                                    </ol>
                                </details>
                                @elseif ($donation->review_note)
                                <p class="truncate text-sm text-slate-700" title="{{ $donation->review_note }}">{{
                                    $donation->review_note }}</p>
                                @else
                                <span class="text-sm text-slate-400">No review note</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 sm:px-6">
                                {{ $donation->donated_at?->format('M j, Y') ?? 'Date unavailable' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($donationStatus === 'received' && $donation->certificate)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                    <x-icon name="check-circle" class="h-3.5 w-3.5" />
                                    Certificate ready
                                </span>
                                @elseif ($donationStatus === 'pending')
                                <span class="text-xs leading-5 text-slate-500">Certificate will be available after donation verification.</span>
                                @elseif ($donationStatus === 'received')
                                <span class="text-xs leading-5 text-amber-700">Certificate is not available. Please contact an administrator.</span>
                                @else
                                <span class="text-xs leading-5 text-slate-500">Certificate unavailable for this donation.</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                @if ($donationStatus === 'received' && $donation->certificate)
                                <div class="flex flex-col items-end gap-2">
                                    {{-- <a href="{{ route('donations.certificate.view', $donation) }}" target="_blank" rel="noopener"
                                        class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg bg-[#1F4730] px-3 text-sm font-semibold text-white transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                                        <x-icon name="file-text" class="h-4 w-4" />
                                        View certificate
                                    </a> --}}
                                    <a href="{{ route('donations.certificate', $donation) }}"
                                        class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-[#1F4730] px-3 text-sm font-semibold text-[#1F4730] transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                                        <x-icon name="download" class="h-4 w-4" />
                                        Download PDF
                                    </a>
                                </div>
                                @elseif ($donationStatus === 'rejected')
                                <a href="{{ route('donations.resubmit.create', $donation) }}"
                                    class="inline-flex min-h-9 items-center justify-center rounded-lg bg-[#1F4730] px-3 text-sm font-semibold text-white transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                                    Resubmit
                                </a>
                                @else
                                <span class="text-sm text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($donations->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $donations->links('vendor.pagination.default') }}
            </div>
            @endif
        </div>
        @else
        <section
            class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800">
                <x-icon name="heart-handshake" class="h-7 w-7" />
            </span>
            <h2 class="mt-4 text-lg font-bold text-slate-900">No donations yet</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                When you support a project, your contribution and its verification progress will appear here.
            </p>
            <a href="{{ route('public.projects.index') }}" class="btn-primary mt-5">Browse projects</a>
        </section>
        @endif
    </div>
</section>
@endsection
