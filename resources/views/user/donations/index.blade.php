@inject('currency', 'App\Services\CurrencyService')
@extends(request()->routeIs('role.*') ? 'layouts.app' : 'layouts.public')

@section('title', 'My donations')
@section('content')
@php
    $workspaceHistory = request()->routeIs('role.*');
@endphp

<section class="bg-[#f5f8f6] {{ $workspaceHistory ? 'py-2 sm:py-3' : 'py-8 sm:py-12' }}">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 shadow-sm" role="status">
                <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        <header class="mb-6 flex flex-col gap-5 rounded-2xl border border-slate-200/80 bg-white px-5 py-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-6">
            <div class="flex min-w-0 items-start gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800 sm:h-14 sm:w-14">
                    <x-icon name="heart-handshake" class="h-7 w-7" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Personal records</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">My donations</h1>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Review your contributions, payment status, and donation details.</p>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-3 sm:justify-end">
                <div class="min-w-36 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Donations recorded</p>
                    <p class="mt-1 text-xl font-bold tabular-nums text-slate-950">{{ number_format($donations->total()) }}</p>
                </div>
                @unless ($workspaceHistory)
                    <a href="{{ route('public.projects.index') }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                        Explore projects
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                @endunless
            </div>
        </header>

        @if ($donations->isNotEmpty())
            <section aria-labelledby="donation-history-heading">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 id="donation-history-heading" class="text-lg font-bold text-slate-950">Donation history</h2>
                        <p class="mt-1 text-sm text-slate-600">Your contributions and their latest verification status.</p>
                    </div>
                    <p class="text-xs font-medium text-slate-500">
                        Showing {{ number_format($donations->firstItem()) }}–{{ number_format($donations->lastItem()) }}
                        of {{ number_format($donations->total()) }}
                    </p>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach ($donations as $donation)
                        @php
                            $latestPayment = $donation->payments->sortByDesc('id')->first();
                            $paymentStatus = $latestPayment?->status?->key;
                            $paymentLabel = $latestPayment?->status_label
                                ?? $donation->status?->label
                                ?? $donation->status?->value
                                ?? 'Pending';
                        @endphp

                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                            <header class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 sm:px-6">
                                <div class="flex min-w-0 items-center gap-3.5">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-slate-600">
                                        <x-icon name="file-text" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">
                                            Donation {{ $donation->donation_code }}
                                        </p>
                                        <h3 class="mt-1 truncate text-base font-bold text-slate-950">
                                            {{ $donation->project?->name ?? 'Project unavailable' }}
                                        </h3>
                                    </div>
                                </div>
                                @if ($latestPayment)
                                    <x-donations.status-badge type="payment" :status="$paymentStatus" :label="$paymentLabel" />
                                @else
                                    <x-donations.status-badge :status="$donation->status?->key" :label="$paymentLabel" />
                                @endif
                            </header>

                            <dl class="grid grid-cols-2 gap-x-5 gap-y-4 border-t border-slate-100 px-5 py-4 sm:grid-cols-3 sm:px-6">
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Amount</dt>
                                    <dd class="mt-1 text-sm font-bold tabular-nums text-slate-900">{{ $currency->format($donation->amount) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Donated</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-700">{{ $donation->donated_at?->format('M j, Y') ?? 'Date unavailable' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Payment method</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-700">{{ $latestPayment?->method_label ?? 'Not selected' }}</dd>
                                </div>
                            </dl>

                            <footer class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3 sm:px-6">
                                <a href="{{ route('donations.show', $donation) }}"
                                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                                    View details
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </a>
                                @if ($paymentStatus === 'rejected')
                                    <a href="{{ route('donations.resubmit.create', $donation) }}"
                                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#1F4730] px-4 text-sm font-semibold text-white transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                                        Resubmit
                                    </a>
                                @endif
                            </footer>
                        </article>
                    @endforeach
                </div>

                @if ($donations->hasPages())
                    <div class="mt-4 rounded-xl border border-slate-200 bg-white px-5 py-4">
                        {{ $donations->links('vendor.pagination.default') }}
                    </div>
                @endif
            </section>
        @elseif (! $workspaceHistory)
            <section class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800">
                    <x-icon name="heart-handshake" class="h-7 w-7" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">No donations yet</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                    When you support a project, your contribution and verification progress will appear here.
                </p>
                <a href="{{ route('public.projects.index') }}" class="btn-primary mt-5">Browse projects</a>
            </section>
        @endif
    </div>
</section>
@endsection
