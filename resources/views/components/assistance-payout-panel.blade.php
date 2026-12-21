@php($disbursement = $application->disbursement)

<section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
    <div>
        <h2 class="text-base font-bold text-slate-900">Payment and receipt</h2>
        <p class="mt-1 text-sm text-slate-500">
            The approved amount is deducted from the fund when the administrator marks it as paid. Receipt confirmation records delivery only.
        </p>
    </div>

    @if (! $disbursement?->payment_method)
        <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Waiting for the applicant to choose a payment method.
        </p>
    @else
        <dl class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-xl bg-slate-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Payment method</dt>
                <dd class="mt-1 font-semibold text-slate-900">
                    {{ $disbursement->payment_method === 'transfer' ? 'Online transfer' : 'In-person collection' }}
                </dd>
                @if ($disbursement->payment_method === 'transfer')
                    <p class="mt-1 text-sm text-slate-600">{{ $disbursement->payment_provider }}</p>
                    <p class="text-sm text-slate-600">{{ $disbursement->payment_account_holder }}</p>
                    <p class="break-all text-sm text-slate-600">{{ $disbursement->payment_account_number }}</p>
                @else
                    <p class="mt-1 text-sm text-slate-600">{{ $application->contact_phone }}</p>
                    @if ($disbursement->collection_date)
                        <p class="text-sm text-slate-600">Preferred date: {{ $disbursement->collection_date->format('M j, Y') }}</p>
                    @endif
                    @if ($disbursement->collection_instructions)
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $disbursement->collection_instructions }}</p>
                    @endif
                @endif
            </div>
            <div class="rounded-xl bg-emerald-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-emerald-900/70">Approved amount</dt>
                <dd class="mt-1 text-lg font-bold text-emerald-950">
                    @if ($application->approved_amount !== null)
                        {{ $currency->format($application->approved_amount) }}
                    @else
                        Amount not recorded
                    @endif
                </dd>
                @if ($disbursement?->disbursed_at)
                    <p class="mt-1 text-sm text-emerald-900">
                        Paid {{ $disbursement->disbursed_at->format('M j, Y g:i A') }}
                        @if ($disbursement->disburser)
                            by {{ $disbursement->disburser->name }}
                        @endif
                    </p>
                @else
                    <p class="mt-1 text-xs text-emerald-900/70">Not yet paid by the administrator</p>
                @endif
                @if ($disbursement?->received_at)
                    <p class="mt-1 text-sm font-semibold text-emerald-900">
                        Applicant confirmed receipt {{ $disbursement->received_at->format('M j, Y g:i A') }}
                    </p>
                @elseif ($disbursement?->disbursed_at)
                    <p class="mt-1 text-sm text-amber-800">Waiting for the applicant to confirm receipt.</p>
                @endif
            </div>
        </dl>
    @endif

    @if ($application->approved_amount === null)
        <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            The approved amount is missing. This payout cannot be recorded until the amount is corrected.
        </p>
    @endif

    @if (auth()->user()->can('manage disbursements') && $disbursement?->payment_method && ! $disbursement?->disbursed_at && $application->approved_amount !== null)
        <form method="POST" action="{{ route(
            $routePrefix.'financial-assistance-applications.mark-paid',
            $routeParameters + ['application' => $application]
        ) }}">
            @csrf
            @method('PATCH')
            @error('payment')<p class="mb-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            <button type="submit"
                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                Mark as paid
            </button>
        </form>
    @elseif (! $admin && $disbursement?->disbursed_at && ! $disbursement?->received_at)
        <form method="POST" action="{{ route(
            'financial-assistance-applications.confirm-receipt',
            ['application' => $application]
        ) }}">
            @csrf
            @method('PATCH')
            @error('receipt')<p class="mb-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            <p class="mb-3 text-sm text-slate-600">
                Confirm only after you have received the full approved amount.
            </p>
            <button type="submit"
                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                I have received the full amount
            </button>
        </form>
    @elseif (! $admin && $disbursement?->received_at)
        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
            Receipt confirmed on {{ $disbursement->received_at->format('M j, Y g:i A') }}.
        </p>
    @endif
</section>
