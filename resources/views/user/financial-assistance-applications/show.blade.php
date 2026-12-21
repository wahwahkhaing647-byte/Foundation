@extends('layouts.public')

@section('title', 'My Financial Assistance Application')
@section('description', 'View your application and its disbursement status.')

@section('content')
@inject('currency', 'App\\Services\\CurrencyService')
@php
    $isApproved = $data->status?->key === 'approved';
    $approvedAmount = $data->approved_amount ?? $data->requested_amount;
    $disbursement = $data->disbursement;
    $paymentMethodSelected = filled($disbursement?->payment_method);
    $paymentSent = $disbursement?->disbursed_at !== null;
    $receiptConfirmed = $disbursement?->received_at !== null;
    $steps = [
        ['Application', 'Completed'],
        ['Review', 'Approved'],
        ['Payment method', $paymentMethodSelected ? 'Completed' : 'Current step'],
        ['Admin payment', $paymentSent ? 'Completed' : ($paymentMethodSelected ? 'Current step' : 'Waiting')],
        ['Confirm receipt', $receiptConfirmed ? 'Completed' : ($paymentSent ? 'Current step' : 'Waiting')],
    ];
    $currentStep = $receiptConfirmed ? count($steps) : ($paymentSent ? 4 : ($paymentMethodSelected ? 3 : 2));
@endphp

<section class="min-h-[70vh] bg-slate-50 py-6 sm:py-9">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-slate-500 sm:text-sm">
            <a href="{{ route('financial-assistance-applications.index') }}" class="inline-flex items-center gap-2 hover:text-emerald-800"><span aria-hidden="true">⌂</span> My applications</a>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-slate-700">{{ $isApproved ? 'Select payment method' : 'Application details' }}</span>
        </nav>

        @if ($isApproved)
            <section class="mb-4 rounded-xl border border-emerald-100 bg-white px-4 py-3 shadow-sm sm:px-6" aria-label="Application progress">
                <ol class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-5 sm:gap-2">
                    @foreach ($steps as $step)
                        <li class="flex min-w-0 items-center gap-2">
                            <span @class([
                                'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                'bg-emerald-700 text-white' => $loop->index === $currentStep && ! $receiptConfirmed,
                                'bg-emerald-100 text-emerald-800' => $loop->index < $currentStep,
                                'bg-slate-100 text-slate-500' => $loop->index > $currentStep,
                            ])>{{ $loop->index < $currentStep ? '✓' : $loop->iteration }}</span>
                            <span class="min-w-0">
                                <span @class(['block truncate text-xs font-semibold sm:text-sm', 'text-slate-900' => $loop->index === $currentStep && ! $receiptConfirmed, 'text-slate-700' => $loop->index !== $currentStep || $receiptConfirmed])>{{ $step[0] }}</span>
                                <span class="block text-[10px] text-slate-500 sm:text-xs">{{ $step[1] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-100 bg-gradient-to-r from-emerald-50 to-white px-4 py-3 sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm text-emerald-800">✓</span>
                    <div>
                        <h1 class="text-sm font-bold text-emerald-950">
                            @if ($receiptConfirmed)
                                Receipt confirmed
                            @elseif ($paymentSent)
                                Your payment has been sent
                            @else
                                Your application has been approved!
                            @endif
                        </h1>
                        <p class="mt-0.5 text-xs text-slate-600">
                            @if ($receiptConfirmed)
                                Thank you for confirming receipt of the full approved amount.
                            @elseif ($paymentSent)
                                Please confirm receipt after you receive the full approved amount.
                            @elseif ($paymentMethodSelected)
                                Your payment method is saved. The administrator will process the payment.
                            @else
                                Choose how you would like to receive the full approved amount.
                            @endif
                        </p>
                    </div>
                </div>
                <dl class="flex gap-5 text-xs sm:gap-8">
                    <div>
                        <dt class="text-slate-500">Application No.</dt>
                        <dd class="mt-1 font-semibold text-slate-800">FA-{{ now()->format('Y') }}-{{ str_pad((string) $data->getKey(), 4, '0', STR_PAD_LEFT) }}</dd>
                    </div>
                    <div class="border-l border-emerald-200 pl-5 sm:pl-8">
                        <dt class="text-slate-500">Approved amount</dt>
                        <dd class="mt-1 font-bold text-emerald-800">{{ $currency->format($approvedAmount) }}</dd>
                    </div>
                </dl>
            </section>

            @if ($paymentSent)
                <x-assistance-payout-panel :application="$data" :currency="$currency" />
            @else
            @if ($paymentMethodSelected)
                <p class="mb-3 rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 text-xs text-blue-900">
                    Your payment details are saved. You may update them until the administrator marks the amount as paid.
                </p>
            @endif
            <form method="POST" action="{{ route('financial-assistance-applications.payment-selection', $data) }}" class="space-y-4">
                @csrf
                @if ($errors->any())
                    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            <section aria-labelledby="payment-method-heading">
                <h2 id="payment-method-heading" class="mb-2 border-l-4 border-emerald-700 pl-2 text-sm font-bold text-slate-900">Payment Method</h2>
                <div class="grid gap-3 lg:grid-cols-2">
                    <article data-payment-card="transfer" class="overflow-hidden rounded-xl border border-emerald-700 bg-white shadow-sm">
                        <div class="border-b border-emerald-100 bg-emerald-50/80 px-3 py-2.5">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="radio" name="payment_method" value="transfer" @checked(old('payment_method', $disbursement?->payment_method ?? 'transfer') === 'transfer') class="h-4 w-4 accent-emerald-700">
                                <span class="flex-1">
                                    <span class="block text-sm font-bold text-slate-900">Online transfer</span>
                                    <span class="mt-0.5 block text-xs text-slate-600">Receive assistance through a bank or mobile payment.</span>
                                </span>
                                <span class="text-xs font-bold text-emerald-800">KPay · WavePay · Bank</span>
                            </label>
                        </div>
                        <fieldset data-payment-fields class="space-y-2.5 p-3">
                            <div>
                                <label for="payment-provider" class="mb-1 block text-xs font-semibold text-slate-700">Payment provider <span class="text-rose-600">*</span></label>
                                <select id="payment-provider" name="payment_provider" data-payment-required required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                                    <option @selected(old('payment_provider', $disbursement?->payment_provider ?? 'AYA Bank') === 'AYA Bank')>AYA Bank</option>
                                    <option @selected(old('payment_provider', $disbursement?->payment_provider) === 'KBZ Bank')>KBZ Bank</option>
                                    <option @selected(old('payment_provider', $disbursement?->payment_provider) === 'KBZPay')>KBZPay</option>
                                    <option @selected(old('payment_provider', $disbursement?->payment_provider) === 'WavePay')>WavePay</option>
                                </select>
                            </div>
                            <div>
                                <label for="account-holder" class="mb-1 block text-xs font-semibold text-slate-700">Account holder name <span class="text-rose-600">*</span></label>
                                <input id="account-holder" name="account_holder" type="text" autocomplete="name" value="{{ old('account_holder', $disbursement?->payment_account_holder ?? $data->user?->name) }}" data-payment-required required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                            </div>
                            <div>
                                <label for="account-number" class="mb-1 block text-xs font-semibold text-slate-700">Account number <span class="text-rose-600">*</span></label>
                                <input id="account-number" name="account_number" type="text" inputmode="numeric" autocomplete="off" value="{{ old('account_number', $disbursement?->payment_account_number) }}" data-payment-required required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                            </div>
                            <p class="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-900">Make sure the account name matches your registered name.</p>
                        </fieldset>
                    </article>

                    <article data-payment-card="collection" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 bg-slate-50 px-3 py-2.5">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="radio" name="payment_method" value="collection" @checked(old('payment_method', $disbursement?->payment_method) === 'collection') class="h-4 w-4 accent-emerald-700">
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">In-person collection</span>
                                    <span class="mt-0.5 block text-xs text-slate-600">Collect the assistance at our foundation office.</span>
                                </span>
                            </label>
                        </div>
                        <fieldset data-payment-fields disabled class="space-y-2.5 p-3">
                            <div>
                                <label for="contact-phone" class="mb-1 block text-xs font-semibold text-slate-700">Contact phone <span class="text-rose-600">*</span></label>
                                <input id="contact-phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $data->contact_phone) }}" data-payment-required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                            </div>
                            <div>
                                <label for="collection-date" class="mb-1 block text-xs font-semibold text-slate-700">Preferred collection date <span class="text-slate-400">(optional)</span></label>
                                <input id="collection-date" name="collection_date" type="date" value="{{ old('collection_date', $disbursement?->collection_date?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                            </div>
                            <div>
                                <label for="collection-instructions" class="mb-1 block text-xs font-semibold text-slate-700">Collection instructions <span class="text-slate-400">(optional)</span></label>
                                <textarea id="collection-instructions" name="collection_instructions" rows="3" placeholder="Any special instructions..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">{{ old('collection_instructions', $disbursement?->collection_instructions) }}</textarea>
                            </div>
                        </fieldset>
                    </article>
                </div>
            </section>

            <p class="mt-3 rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs text-emerald-900">You can change your payment method before the disbursement process begins.</p>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('financial-assistance-applications.index') }}" class="inline-flex min-h-9 items-center gap-2 rounded-full border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50">← Back</a>
                <button type="submit" class="inline-flex min-h-9 items-center gap-2 rounded-full bg-emerald-800 px-4 text-xs font-semibold text-white hover:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">✓ Save Payment Method</button>
            </div>
            </form>
            @endif
        @else
            <header class="relative isolate overflow-hidden rounded-3xl border border-emerald-100 bg-gradient-to-br from-white via-white to-emerald-50 p-5 shadow-sm sm:p-8">
                <div aria-hidden="true" class="absolute -right-12 -top-16 h-56 w-56 rounded-full bg-emerald-100/70 blur-3xl"></div>
                <div class="relative flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-800 text-white shadow-lg shadow-emerald-950/15 sm:h-14 sm:w-14">
                            <x-icon name="layers" class="h-6 w-6" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Financial assistance · Application #{{ $data->getKey() }}</p>
                            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $data->project?->name ?? 'Financial assistance request' }}</h1>
                            <p class="mt-2 inline-flex items-center gap-1.5 text-sm text-slate-600">
                                <x-icon name="calendar" class="h-4 w-4 text-slate-400" />
                                Submitted {{ $data->created_at?->format('M j, Y \\a\\t g:i A') }}
                            </p>
                        </div>
                    </div>
                    <span @class([
                        'inline-flex shrink-0 items-center gap-2 self-start rounded-full px-3.5 py-2 text-sm font-semibold ring-1 ring-inset',
                        'bg-amber-50 text-amber-800 ring-amber-200' => $data->status?->key === 'pending',
                        'bg-emerald-50 text-emerald-800 ring-emerald-200' => $isApproved,
                        'bg-rose-50 text-rose-800 ring-rose-200' => $data->status?->key === 'rejected',
                        'bg-slate-100 text-slate-700 ring-slate-200' => ! in_array($data->status?->key, ['pending', 'approved', 'rejected'], true),
                    ])>
                        <span @class([
                            'h-2 w-2 rounded-full',
                            'bg-amber-500' => $data->status?->key === 'pending',
                            'bg-emerald-500' => $isApproved,
                            'bg-rose-500' => $data->status?->key === 'rejected',
                            'bg-slate-500' => ! in_array($data->status?->key, ['pending', 'approved', 'rejected'], true),
                        ])></span>
                        {{ $data->status?->label ?? 'Unknown status' }}
                    </span>
                </div>
            </header>

            <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(19rem,0.8fr)]">
                <div class="space-y-5">
                    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                        <header class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800">
                                <x-icon name="file-text" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="font-bold text-slate-900">Your request</h2>
                                <p class="mt-0.5 text-xs text-slate-500">The details you provided for this project.</p>
                            </div>
                        </header>
                        <div class="p-5 sm:p-6">
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Reason for assistance</p>
                            <div class="mt-3 rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50/80 to-white p-4 sm:p-5">
                                <p class="whitespace-pre-line text-sm leading-7 text-slate-700">{{ $data->reason }}</p>
                            </div>
                        </div>
                    </article>
                    @if ($data->media->isNotEmpty())
                        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03] sm:p-6">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                                    <x-icon name="file-text" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h2 class="font-bold text-slate-900">Supporting documents</h2>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $data->media->count() }} {{ \Illuminate\Support\Str::plural('file', $data->media->count()) }} attached</p>
                                </div>
                            </div>
                            <ul class="mt-4 space-y-2">
                                @foreach ($data->media as $media)
                                    <li>
                                        <a href="{{ route('financial-assistance-applications.documents.download', ['application' => $data, 'document' => $media]) }}" class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/80 px-3 py-3 text-sm font-semibold text-[#1F4730] transition hover:border-emerald-200 hover:bg-emerald-50">
                                            <x-icon name="file-text" class="h-4 w-4 shrink-0" />
                                            <span class="min-w-0 flex-1 truncate">{{ $media->original_filename }}</span>
                                            <x-icon name="download" class="h-4 w-4 shrink-0 text-emerald-800" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    @endif
                    @if ($data->review_note)
                        <article class="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-5 sm:p-6">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-800 shadow-sm">
                                    <x-icon name="check-circle" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h2 class="font-bold text-slate-900">Update from the review team</h2>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $data->review_note }}</p>
                                    @if ($data->reviewer)
                                        <p class="mt-3 text-xs font-medium text-slate-500">{{ $data->reviewer->name }} · {{ $data->reviewed_at?->format('M j, Y') }}</p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endif
                </div>

                <aside class="space-y-4 lg:sticky lg:top-24">
                    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#163f32] to-[#0d3026] p-5 text-white shadow-lg shadow-emerald-950/10 sm:p-6">
                        <div aria-hidden="true" class="absolute -right-10 -top-12 h-36 w-36 rounded-full bg-emerald-300/10 blur-2xl"></div>
                        <div class="relative">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs font-bold uppercase tracking-[0.12em] text-emerald-100/75">Requested amount</p>
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-emerald-100">
                                    <x-icon name="coins" class="h-5 w-5" />
                                </span>
                            </div>
                            <p class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">{{ $currency->format($data->requested_amount) }}</p>
                            <div class="mt-5 flex items-center justify-between gap-3 border-t border-white/15 pt-4">
                                <span class="inline-flex items-center gap-2 text-sm text-emerald-50/80">
                                    <x-icon name="users-round" class="h-4 w-4" />
                                    Household size
                                </span>
                                <span class="text-sm font-semibold text-white">{{ $data->family_member_count }} {{ (int) $data->family_member_count === 1 ? 'person' : 'people' }}</span>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03] sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-800">
                                <x-icon name="user-round" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="font-bold text-slate-900">Contact information</h2>
                                <p class="mt-0.5 text-xs text-slate-500">Details linked to your request.</p>
                            </div>
                        </div>
                        <dl class="mt-5 space-y-4">
                            <div class="rounded-xl bg-slate-50 px-3.5 py-3">
                                <dt class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-400">Phone</dt>
                                <dd class="mt-1.5 text-sm font-semibold text-slate-800">{{ $data->contact_phone }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3.5 py-3">
                                <dt class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-400">Home address</dt>
                                <dd class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $data->home_address }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03] sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-800">
                                <x-icon name="calendar" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="font-bold text-slate-900">Submission details</h2>
                                <p class="mt-0.5 text-xs text-slate-500">A quick reference for your request.</p>
                            </div>
                        </div>
                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Application</dt>
                                <dd class="font-semibold text-slate-800">FA-{{ now()->format('Y') }}-{{ str_pad((string) $data->getKey(), 4, '0', STR_PAD_LEFT) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Submitted</dt>
                                <dd class="text-right font-medium text-slate-800">{{ $data->created_at?->format('M j, Y') }}</dd>
                            </div>
                        </dl>
                    </section>
                </aside>
            </div>
        @endif
    </div>
</section>
@if ($isApproved)
    <script>
        (() => {
            const options = document.querySelectorAll('input[name="payment_method"]');

            const updatePaymentFields = () => {
                options.forEach((option) => {
                    const card = option.closest('[data-payment-card]');
                    const selected = option.checked;

                    const fields = card.querySelector('[data-payment-fields]');
                    fields.disabled = !selected;
                    fields.querySelectorAll('[data-payment-required]').forEach((field) => {
                        field.required = selected;
                    });
                    card.classList.toggle('border-emerald-700', selected);
                    card.classList.toggle('border-slate-200', !selected);

                    const header = card.firstElementChild;
                    header.classList.toggle('border-emerald-100', selected);
                    header.classList.toggle('bg-emerald-50/80', selected);
                    header.classList.toggle('border-slate-100', !selected);
                    header.classList.toggle('bg-slate-50', !selected);
                });
            };

            options.forEach((option) => option.addEventListener('change', updatePaymentFields));
            updatePaymentFields();
        })();
    </script>
@endif
@endsection
