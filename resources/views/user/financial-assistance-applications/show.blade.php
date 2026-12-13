@extends('layouts.public')

@section('title', 'My Financial Assistance Application')
@section('description', 'View your application and its disbursement status.')

@section('content')
@inject('currency', 'App\\Services\\CurrencyService')
@php
    $isApproved = $data->status?->key === 'approved';
    $approvedAmount = $data->approved_amount ?? $data->requested_amount;
    $paymentMethodSelected = filled($data->payment_method);
    $paymentSent = $data->disbursed_at !== null;
    $receiptConfirmed = $data->received_at !== null;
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
                                <input type="radio" name="payment_method" value="transfer" @checked(old('payment_method', $data->payment_method ?? 'transfer') === 'transfer') class="h-4 w-4 accent-emerald-700">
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
                                    <option @selected(old('payment_provider', $data->payment_provider ?? 'AYA Bank') === 'AYA Bank')>AYA Bank</option>
                                    <option @selected(old('payment_provider', $data->payment_provider) === 'KBZ Bank')>KBZ Bank</option>
                                    <option @selected(old('payment_provider', $data->payment_provider) === 'KBZPay')>KBZPay</option>
                                    <option @selected(old('payment_provider', $data->payment_provider) === 'WavePay')>WavePay</option>
                                </select>
                            </div>
                            <div>
                                <label for="account-holder" class="mb-1 block text-xs font-semibold text-slate-700">Account holder name <span class="text-rose-600">*</span></label>
                                <input id="account-holder" name="account_holder" type="text" autocomplete="name" value="{{ old('account_holder', $data->payment_account_holder ?? $data->user?->name) }}" data-payment-required required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                            </div>
                            <div>
                                <label for="account-number" class="mb-1 block text-xs font-semibold text-slate-700">Account number <span class="text-rose-600">*</span></label>
                                <input id="account-number" name="account_number" type="text" inputmode="numeric" autocomplete="off" value="{{ old('account_number', $data->payment_account_number) }}" data-payment-required required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                            </div>
                            <p class="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-900">Make sure the account name matches your registered name.</p>
                        </fieldset>
                    </article>

                    <article data-payment-card="collection" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 bg-slate-50 px-3 py-2.5">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="radio" name="payment_method" value="collection" @checked(old('payment_method', $data->payment_method) === 'collection') class="h-4 w-4 accent-emerald-700">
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
                                <input id="collection-date" name="collection_date" type="date" value="{{ old('collection_date', $data->collection_date?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">
                            </div>
                            <div>
                                <label for="collection-instructions" class="mb-1 block text-xs font-semibold text-slate-700">Collection instructions <span class="text-slate-400">(optional)</span></label>
                                <textarea id="collection-instructions" name="collection_instructions" rows="3" placeholder="Any special instructions..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/15">{{ old('collection_instructions', $data->collection_instructions) }}</textarea>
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
            <header class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Application #{{ $data->getKey() }}</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">{{ $data->project?->name ?? 'Financial assistance request' }}</h1>
                    <p class="mt-2 text-sm text-slate-600">Submitted {{ $data->created_at?->format('M j, Y \\a\\t g:i A') }}</p>
                </div>
                <span @class(['inline-flex rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-amber-100 text-amber-900' => $data->status?->key === 'pending', 'bg-emerald-100 text-emerald-900' => $isApproved, 'bg-rose-100 text-rose-900' => $data->status?->key === 'rejected', 'bg-slate-100 text-slate-700' => ! in_array($data->status?->key, ['pending', 'approved', 'rejected'], true)])>{{ $data->status?->label ?? 'Unknown status' }}</span>
            </header>

            <div class="mt-7 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_21rem]">
                <div class="space-y-5">
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <h2 class="text-lg font-bold text-slate-900">Your request</h2>
                        <p class="mt-1 text-sm text-slate-500">The details you provided for this project.</p>
                        <div class="mt-6 border-t border-slate-100 pt-5">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Reason for assistance</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $data->reason }}</p>
                        </div>
                    </article>
                    @if ($data->media->isNotEmpty())
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            <h2 class="text-lg font-bold text-slate-900">Supporting documents</h2>
                            <ul class="mt-4 divide-y divide-slate-100">
                                @foreach ($data->media as $media)
                                    <li class="py-3 first:pt-0 last:pb-0"><a href="{{ route('financial-assistance-applications.documents.download', ['application' => $data, 'document' => $media]) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F4730] hover:text-emerald-800"><x-icon name="file-text" class="h-4 w-4" /><span class="underline decoration-emerald-300 underline-offset-4">{{ $media->original_filename }}</span></a></li>
                                @endforeach
                            </ul>
                        </article>
                    @endif
                    @if ($data->review_note)
                        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 sm:p-7">
                            <h2 class="text-lg font-bold text-slate-900">Update from the review team</h2>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $data->review_note }}</p>
                            @if ($data->reviewer)<p class="mt-3 text-xs text-slate-500">{{ $data->reviewer->name }} · {{ $data->reviewed_at?->format('M j, Y') }}</p>@endif
                        </article>
                    @endif
                </div>
                <aside class="space-y-4 lg:sticky lg:top-24">
                    <section class="rounded-2xl bg-[#163f32] p-5 text-white shadow-sm sm:p-6">
                        <p class="text-xs font-bold uppercase tracking-wide text-emerald-100/75">Requested amount</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight">{{ $currency->format($data->requested_amount) }}</p>
                        <div class="mt-5 border-t border-white/15 pt-4 text-sm text-emerald-50/85"><p>Household size <span class="float-right font-semibold text-white">{{ $data->family_member_count }} {{ (int) $data->family_member_count === 1 ? 'person' : 'people' }}</span></p></div>
                    </section>
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-slate-900">Contact information</h2>
                        <dl class="mt-4 space-y-3">
                            <div><dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Phone</dt><dd class="mt-1 text-sm font-medium text-slate-700">{{ $data->contact_phone }}</dd></div>
                            <div><dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Home address</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $data->home_address }}</dd></div>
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
