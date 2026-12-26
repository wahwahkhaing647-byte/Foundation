@props(['project', 'showTrigger' => true, 'autoOpen' => false, 'donation' => null, 'targetReached' => false])

@inject('currency', 'App\Services\CurrencyService')
@inject('generalSupportSettings', 'App\Services\GeneralSupportSettings')

@php
    $isResubmission = $donation !== null;
    $latestPayment = $donation?->payments?->sortByDesc('id')->first();
    $donationOpen = ($project->isDonationOpen() && ! $targetReached) || $isResubmission;
    $canDonate = auth()->user()?->can('donate') ?? false;
    $openOnError = $errors->any()
        && (string) old('project_id') === (string) $project->id;
    $cover = $project->media->first(fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true));
    $coverDataUri = $cover?->inlineDataUri();
    $paymentDetails = config('donations.payment_details', []);
    $kpayDetails = $paymentDetails['kpay'] ?? [];
    $wavepayDetails = $paymentDetails['wavepay'] ?? [];
    $bankDetails = $paymentDetails['bank_transfer'] ?? [];
    $resolveQrImage = static function ($path): ?string {
        if (
            ! is_string($path)
            || $path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
        ) {
            return null;
        }

        return $path;
    };
    $kpayQrImage = $resolveQrImage($kpayDetails['qr_image'] ?? null);
    $wavepayQrImage = $resolveQrImage($wavepayDetails['qr_image'] ?? null);
    $bankAccountNumber = $bankDetails['account_number'] ?? '';
    $cashInstructions = config('donations.cash_instructions');
    $defaultAllocationPercentage = $generalSupportSettings->allocationPercentage();
    $selectedAllocationPercentage = $openOnError
        ? old('general_support_percentage', $defaultAllocationPercentage)
        : ($latestPayment?->selected_general_support_percentage ?? $defaultAllocationPercentage);
    $selectedAllocationPercentage = max($defaultAllocationPercentage, min(100, (int) $selectedAllocationPercentage));
@endphp

<div x-data="{
    open: @js($openOnError || $autoOpen),
    step: @js($openOnError && old('payment_method') ? 2 : ($isResubmission ? 2 : 1)),
    amount: @js($openOnError ? old('amount') : ($donation?->amount ?? '')),
    generalSupportPercentage: @js((int) $selectedAllocationPercentage),
    allocationPreview() {
        const cents = Math.round(Number(this.amount || 0) * 100);
        const supportCents = Math.floor((cents * this.generalSupportPercentage + 50) / 100);
        return {
            support: (supportCents / 100).toLocaleString(undefined, { maximumFractionDigits: 2 }),
            project: ((cents - supportCents) / 100).toLocaleString(undefined, { maximumFractionDigits: 2 }),
            total: (cents / 100).toLocaleString(undefined, { maximumFractionDigits: 2 }),
        };
    },
    paymentMethod: @js($openOnError ? old('payment_method', '') : ($latestPayment?->method ?? '')),
    copyFeedback: '',
    async copyBankAccountNumber() {
        try {
            await navigator.clipboard.writeText(@js($bankAccountNumber));
            this.copyFeedback = 'Account number copied.';
            window.setTimeout(() => this.copyFeedback = '', 2000);
        } catch {
            this.copyFeedback = 'Copy failed. Please copy the account number manually.';
        }
    }
}">
    @if ($showTrigger)
        <button
            type="button"
            @click="open = true"
            @disabled(! $donationOpen)
            title="{{ $donationOpen ? 'Donate to ' . $project->name : ($targetReached ? 'Funding target reached' : 'Donations are closed') }}"
            {{ $attributes->merge(['class' => 'inline-flex min-h-9 items-center justify-center rounded-lg bg-emerald-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60']) }}
        >
            {{ $slot->isEmpty() ? 'Donate' : $slot }}
        </button>
    @endif

    <template x-teleport="body">
        <div
            x-cloak
            x-show="open"
            x-transition.opacity
            @click.self="open = false"
            @keydown.escape.window="open = false"
            class="fixed inset-0 z-[80] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-3 sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="donation-title-{{ $project->id }}"
        >
            <section class="relative my-auto grid w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-2xl md:grid-cols-[1fr_0.9fr]">
                <div class="hidden flex-col bg-slate-50 md:flex">
                    @if ($coverDataUri)
                        <img src="{{ $coverDataUri }}" alt="Cover image for {{ $project->name }}" class="h-72 w-full object-cover">
                    @else
                        <div class="flex h-72 items-center justify-center bg-gradient-to-br from-emerald-100 via-emerald-50 to-teal-100 text-emerald-800" aria-hidden="true">
                            <x-icon name="shield" class="h-16 w-16 opacity-60" />
                        </div>
                    @endif
                    <div class="p-7">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">{{ $isResubmission ? 'Update donation submission' : 'Support this project' }}</p>
                        <h2 class="mt-2 text-2xl font-bold text-slate-950">{{ $project->name }}</h2>
                        <p class="mt-3 line-clamp-5 text-sm leading-6 text-slate-600">
                            {{ $project->description ?: 'Your contribution helps this project make a lasting difference.' }}
                        </p>
                    </div>
                </div>

                <div class="max-h-[min(90vh,48rem)] overflow-y-auto p-5 sm:p-8">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 id="donation-title-{{ $project->id }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-900">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                                    <x-icon name="shield" class="h-5 w-5" />
                                </span>
                                {{ $isResubmission ? 'Resubmit donation' : 'Donation submission' }}
                            </h2>
                            <p class="mt-4 text-xl font-bold text-slate-950 md:hidden">{{ $project->name }}</p>
                        </div>
                        <button
                            type="button"
                            @click="open = false"
                            class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                            aria-label="Close donation form"
                        >
                            <x-icon name="x" class="h-5 w-5" />
                        </button>
                    </div>

                    @if (! $donationOpen)
                        <p class="mt-8 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                            {{ $targetReached && ! $isResubmission
                                ? 'This project has reached its fundraising target. New donations are closed.'
                                : 'Donations are closed for this project.' }}
                        </p>
                    @elseif (auth()->guest())
                        <p class="mt-8 text-sm leading-6 text-slate-600">Sign in to donate to this project.</p>
                        <a href="{{ route('login') }}" class="btn-primary mt-5 w-full">Sign in to donate</a>
                    @elseif (! $canDonate)
                        <p class="mt-8 text-sm leading-6 text-slate-600">Donation access is not enabled for your account. Please contact an administrator for help.</p>
                    @else
                        <form method="POST" action="{{ $isResubmission ? route('donations.resubmit', $donation) : route('donations.pledge', $project) }}" enctype="multipart/form-data" class="mt-6">
                            @csrf
                            <input type="hidden" name="project_id" value="{{ $project->id }}">

                            <div x-show="step === 1" class="space-y-5">
                                <div>
                                    <p class="field-label">Choose an amount</p>
                                    <div class="grid grid-cols-3 gap-2">
                                        @foreach ([700000, 350000, 150000, 70000, 35000, 15000] as $suggestedAmount)
                                            <button
                                                type="button"
                                                @click="amount = '{{ $suggestedAmount }}'"
                                                :aria-pressed="amount === '{{ $suggestedAmount }}'"
                                                :class="amount === '{{ $suggestedAmount }}' ? 'border-emerald-700 bg-emerald-50 text-emerald-900 ring-1 ring-emerald-700' : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-400'"
                                                class="min-h-11 rounded-lg border px-2 py-2 text-sm font-semibold transition"
                                            >
                                                {{ $currency->code() }} {{ number_format($suggestedAmount) }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div>
                                    <label for="donation-amount-{{ $project->id }}" class="field-label">Donation amount</label>
                                    <div class="flex items-center rounded-lg border border-slate-300 focus-within:border-emerald-700 focus-within:ring-2 focus-within:ring-emerald-700/15">
                                        <input
                                            id="donation-amount-{{ $project->id }}"
                                            x-ref="donationAmount"
                                            x-model="amount"
                                            name="amount"
                                            type="number"
                                            min="1000"
                                            max="9999999999999.99"
                                            step="1"
                                            required
                                            value="{{ $openOnError ? old('amount') : ($donation?->amount ?? '') }}"
                                            class="min-w-0 flex-1 border-0 bg-transparent px-3 py-3 text-xl font-semibold text-slate-900 outline-none focus:ring-0"
                                            placeholder="Enter amount"
                                        >
                                        <span class="px-3 text-sm font-medium text-slate-500">{{ $currency->code() }}</span>
                                    </div>
                                    <x-input-error :messages="$openOnError ? $errors->get('amount') : []" />
                                    <p class="mt-2 text-xs text-slate-500">Minimum donation: {{ $currency->format(1000) }}</p>
                                </div>

                                <div>
                                    <label for="donation-general-support-percentage-{{ $project->id }}" class="field-label">General Support Allocation (%)</label>
                                    <input
                                        id="donation-general-support-percentage-{{ $project->id }}"
                                        name="general_support_percentage"
                                        type="number"
                                        min="{{ $defaultAllocationPercentage }}"
                                        max="100"
                                        step="1"
                                        required
                                        x-model.number="generalSupportPercentage"
                                        class="input-control"
                                    >
                                    <x-input-error :messages="$openOnError ? $errors->get('general_support_percentage') : []" />
                                    <p class="mt-1 text-xs text-slate-500">Minimum {{ $defaultAllocationPercentage }}% · Maximum 100%. General Support is part of your donation, not an additional payment.</p>
                                </div>

                                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4" aria-live="polite">
                                    <h3 class="text-sm font-semibold text-emerald-950">Allocation Preview</h3>
                                    <dl class="mt-2 space-y-1 text-sm text-slate-700">
                                        <div class="flex justify-between gap-3"><dt>General Support</dt><dd class="font-semibold" x-text="allocationPreview().support + ' {{ $currency->code() }}'"></dd></div>
                                        <div class="flex justify-between gap-3"><dt>Project Fund</dt><dd class="font-semibold" x-text="allocationPreview().project + ' {{ $currency->code() }}'"></dd></div>
                                        <div class="flex justify-between gap-3 border-t border-emerald-200 pt-2 font-bold"><dt>Total Donation</dt><dd x-text="allocationPreview().total + ' {{ $currency->code() }}'"></dd></div>
                                    </dl>
                                </div>

                                <button
                                    type="button"
                                    @click="if ($refs.donationAmount.reportValidity()) step = 2"
                                    class="btn-primary w-full"
                                >
                                    Continue to payment method
                                </button>
                            </div>

                            <div x-show="step === 2" x-cloak class="space-y-5">
                                <div>
                                    <div class="mb-3 flex items-center justify-between gap-3">
                                        <div>
                                            <h3 class="text-base font-semibold text-slate-900">Choose a payment method</h3>
                                            <p class="mt-1 text-xs text-slate-500">Donation: <span x-text="Number(amount || 0).toLocaleString()"></span> {{ $currency->code() }}</p>
                                        </div>
                                        <button type="button" @click="step = 1" class="text-sm font-medium text-emerald-800 hover:underline">Change amount</button>
                                    </div>

                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach (\App\Models\DonationPayment::METHODS as $method => $label)
                                            <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-3 py-2 transition hover:border-emerald-400" :class="paymentMethod === '{{ $method }}' ? 'border-emerald-700 bg-emerald-50 ring-1 ring-emerald-700' : ''">
                                                <input
                                                    type="radio"
                                                    name="payment_method"
                                                    value="{{ $method }}"
                                                    x-model="paymentMethod"
                                                    @if ($loop->first) required @endif
                                                    class="h-4 w-4 accent-emerald-700"
                                                >
                                                <span class="text-sm font-semibold text-slate-800">{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <x-input-error :messages="$openOnError ? $errors->get('payment_method') : []" />
                                </div>

                                <div x-show="paymentMethod === 'kpay'" x-transition.opacity x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                                    <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-center">
                                        <div class="flex h-44 w-44 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white p-2">
                                            @if ($kpayQrImage)
                                                <img src="{{ asset($kpayQrImage) }}" alt="KPay payment QR code" class="h-full w-full object-contain">
                                            @else
                                                <p class="px-3 text-center text-xs text-slate-500">KPay QR image is not available yet.</p>
                                            @endif
                                        </div>
                                        <div class="min-w-0 text-center sm:text-left">
                                            <h4 class="text-sm font-semibold text-slate-900">Pay with KPay</h4>
                                            @if (filled($kpayDetails['account_name'] ?? null))
                                                <p class="mt-2 text-xs text-slate-500">Account name</p>
                                                <p class="font-medium text-slate-800">{{ $kpayDetails['account_name'] }}</p>
                                            @endif
                                            @if (filled($kpayDetails['phone'] ?? null))
                                                <p class="mt-2 text-xs text-slate-500">Phone number</p>
                                                <p class="font-medium text-slate-800">{{ $kpayDetails['phone'] }}</p>
                                            @endif
                                            <p class="mt-3 text-xs leading-5 text-slate-500">Scan the QR code with KPay, then enter your transaction reference and upload the payment screenshot below.</p>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="paymentMethod === 'wavepay'" x-transition.opacity x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                                    <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-center">
                                        <div class="flex h-44 w-44 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white p-2">
                                            @if ($wavepayQrImage)
                                                <img src="{{ asset($wavepayQrImage) }}" alt="WavePay payment QR code" class="h-full w-full object-contain">
                                            @else
                                                <p class="px-3 text-center text-xs text-slate-500">WavePay QR image is not available yet.</p>
                                            @endif
                                        </div>
                                        <div class="min-w-0 text-center sm:text-left">
                                            <h4 class="text-sm font-semibold text-slate-900">Pay with WavePay</h4>
                                            @if (filled($wavepayDetails['account_name'] ?? null))
                                                <p class="mt-2 text-xs text-slate-500">Account name</p>
                                                <p class="font-medium text-slate-800">{{ $wavepayDetails['account_name'] }}</p>
                                            @endif
                                            @if (filled($wavepayDetails['phone'] ?? null))
                                                <p class="mt-2 text-xs text-slate-500">Phone number</p>
                                                <p class="font-medium text-slate-800">{{ $wavepayDetails['phone'] }}</p>
                                            @endif
                                            <p class="mt-3 text-xs leading-5 text-slate-500">Scan the QR code with WavePay, then enter your transaction reference and upload the payment screenshot below.</p>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="paymentMethod === 'bank_transfer'" x-transition.opacity x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                                    <h4 class="text-sm font-semibold text-slate-900">Bank transfer details</h4>
                                    <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <dt class="text-xs text-slate-500">Bank name</dt>
                                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $bankDetails['bank_name'] ?? 'Not configured' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-slate-500">Account holder</dt>
                                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $bankDetails['account_holder'] ?? 'Not configured' }}</dd>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <dt class="text-xs text-slate-500">Account number</dt>
                                            <dd class="mt-1 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                                <span class="break-all font-mono text-sm font-semibold text-slate-900">{{ $bankAccountNumber ?: 'Not configured' }}</span>
                                                @if (filled($bankAccountNumber))
                                                    <button type="button" @click="copyBankAccountNumber()" class="btn-secondary min-h-9 px-3 py-1.5 text-xs">
                                                        <x-icon name="copy" class="h-4 w-4" />
                                                        Copy
                                                    </button>
                                                @endif
                                            </dd>
                                            <p x-show="copyFeedback" x-text="copyFeedback" aria-live="polite" class="mt-1 text-xs text-slate-500"></p>
                                        </div>
                                        @if (filled($bankDetails['branch'] ?? null))
                                            <div>
                                                <dt class="text-xs text-slate-500">Branch</dt>
                                                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $bankDetails['branch'] }}</dd>
                                            </div>
                                        @endif
                                    </dl>
                                    <p class="mt-3 text-xs leading-5 text-slate-500">After transferring, enter your transaction reference and upload the payment screenshot below.</p>
                                </div>

                                <div x-show="paymentMethod && paymentMethod !== 'cash'" x-transition.opacity x-cloak class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <div>
                                        <label for="donation-transaction-reference-{{ $project->id }}" class="field-label">Transaction reference</label>
                                        <input
                                            id="donation-transaction-reference-{{ $project->id }}"
                                            name="transaction_reference"
                                            type="text"
                                            x-bind:required="paymentMethod !== 'cash'"
                                            x-bind:disabled="!paymentMethod || paymentMethod === 'cash'"
                                            value="{{ $openOnError ? old('transaction_reference') : ($latestPayment?->transaction_reference ?? '') }}"
                                            class="input-control"
                                            maxlength="255"
                                            placeholder="Enter the transaction reference"
                                        >
                                        <x-input-error :messages="$openOnError ? $errors->get('transaction_reference') : []" />
                                    </div>
                                    <div>
                                        <label for="donation-screenshot-{{ $project->id }}" class="field-label">Payment screenshot</label>
                                        <input
                                            id="donation-screenshot-{{ $project->id }}"
                                            name="payment_screenshot"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                            x-bind:required="paymentMethod !== 'cash'"
                                            x-bind:disabled="!paymentMethod || paymentMethod === 'cash'"
                                            class="input-control file:mr-3 file:rounded-md file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-800"
                                        >
                                        <p class="mt-1 text-xs text-slate-500">JPG, PNG, or WebP; maximum 5 MB.</p>
                                        <x-input-error :messages="$openOnError ? $errors->get('payment_screenshot') : []" />
                                    </div>
                                </div>

                                <div x-show="paymentMethod === 'cash'" x-transition.opacity x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                                    <h4 class="text-sm font-semibold text-amber-950">Cash donation</h4>
                                    <p class="mt-1 text-sm leading-5 text-amber-900">{{ $cashInstructions }}</p>
                                </div>

                                <p x-show="paymentMethod && paymentMethod !== 'cash'" class="text-xs leading-5 text-slate-500">Online payments are verified manually by an administrator using the transaction reference and proof.</p>
                                <button type="submit" :disabled="!paymentMethod" class="btn-primary w-full">
                                    {{ $isResubmission ? 'Resubmit donation' : 'Submit donation for review' }}
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </template>
</div>
