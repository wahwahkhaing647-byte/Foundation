<div class="space-y-4">
    <div class="rounded-xl bg-blue-50 p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-900/70">Available for new approvals</p>
        <p class="mt-1 text-lg font-bold text-blue-950">{{ $currency->format($availableBalance) }}</p>
        <p class="mt-1 text-xs text-blue-900/70">
            Approval reserves the chosen amount. The fund balance changes when the administrator marks payment as paid.
        </p>
    </div>

    @if ((float) $maximumApproval > 0)
        <form method="POST" action="{{ route(
            $routePrefix.'financial-assistance-applications.approve',
            $routeParameters + ['application' => $application]
        ) }}" class="space-y-3">
            @csrf
            @method('PATCH')
            <div>
                <label for="approved_amount" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    One-time approved amount <span class="text-rose-600">*</span>
                </label>
                <input id="approved_amount" name="approved_amount" type="number" min="1"
                    max="{{ $maximumApprovalInput }}" step="1" required
                    value="{{ $approvalInput }}"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-900/10">
                <p class="mt-1 text-xs text-slate-500">
                    Up to {{ $currency->format($maximumApproval) }}; cannot exceed the request or available project funds.
                </p>
                @error('approved_amount')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
            <x-primary-button class="w-full justify-center" type="submit">Approve amount</x-primary-button>
        </form>
    @else
        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            No unreserved project funds are available for this approval. Resolve other pending applications or review this amount later.
        </p>
    @endif
</div>
