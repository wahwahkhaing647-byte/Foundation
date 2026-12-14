<section class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-950">Project fund</h2>
            <p class="mt-1 text-sm text-slate-600">
                Assistance reduces the fund balance when the administrator marks it as paid. Approved amounts awaiting payment are reserved.
            </p>
        </div>
        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900">
            {{ number_format($summary['progress'], 1) }}% of goal funded
        </span>
    </div>

    <div class="mt-5 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar"
        aria-label="Fundraising goal progress" aria-valuemin="0" aria-valuemax="100"
        aria-valuenow="{{ (int) round($summary['progress']) }}">
        <div class="h-full rounded-full bg-emerald-600 transition-all"
            style="width: {{ $summary['progress'] }}%"></div>
    </div>

    <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-xl bg-emerald-50/70 p-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-emerald-900/70">Fundraising goal</dt>
            <dd class="mt-1 text-lg font-bold text-emerald-950">{{ $currency->format($summary['goal']) }}</dd>
            <p class="mt-1 text-xs text-emerald-900/70">Project target, not the available balance</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Verified donation income</dt>
            <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($summary['income']) }}</dd>
        </div>
        @if ($admin)
            <div class="rounded-xl bg-amber-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-amber-900/70">Donation payments awaiting verification</dt>
                <dd class="mt-1 text-lg font-bold text-amber-950">{{ $currency->format($summary['pending_donations']) }}</dd>
                <p class="mt-1 text-xs text-amber-900/70">Not included in fund income</p>
            </div>
            <div class="rounded-xl bg-sky-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-sky-900/70">Pending assistance requests</dt>
                <dd class="mt-1 text-lg font-bold text-sky-950">{{ $currency->format($summary['pending_assistance']) }}</dd>
                <p class="mt-1 text-xs text-sky-900/70">Not deducted unless approved</p>
            </div>
        @endif
        <div class="rounded-xl bg-slate-50 p-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Assistance paid</dt>
            <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($summary['paid_assistance']) }}</dd>
            <p class="mt-1 text-xs text-slate-500">Deducted when payment is marked paid</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Approved, awaiting payment</dt>
            <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($summary['awaiting_payment']) }}</dd>
            <p class="mt-1 text-xs text-slate-500">Reserved, not yet paid</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fund balance</dt>
            <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($summary['fund_balance']) }}</dd>
            <p class="mt-1 text-xs text-slate-500">Received donations minus assistance paid</p>
        </div>
        <div class="rounded-xl bg-violet-50 p-4 sm:col-span-2 lg:col-span-1">
            <dt class="text-xs font-semibold uppercase tracking-wide text-violet-900/70">Available for approval</dt>
            <dd class="mt-1 text-lg font-bold text-violet-950">{{ $currency->format($summary['available_balance']) }}</dd>
            <p class="mt-1 text-xs text-violet-900/70">Donations received less all approved assistance</p>
        </div>
    </dl>
</section>
