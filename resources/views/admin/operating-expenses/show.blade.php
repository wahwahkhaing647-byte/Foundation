@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'Operating Expense ' . $expense->expense_code)
@section('content')
@php
    $status = $expense->status?->key;
    $canEdit = in_array($status, ['draft', 'pending'], true)
        && auth()->user()->can('edit operating expenses')
        && (int) $expense->created_by === (int) auth()->id();
    $canCancel = in_array($status, ['draft', 'pending', 'approved'], true)
        && auth()->user()->can('edit operating expenses')
        && (int) $expense->created_by === (int) auth()->id();
    $statusLabel = $status === 'pending'
        ? 'Pending Approval'
        : ($expense->status?->label ?: \Illuminate\Support\Str::headline($status ?: 'unknown'));
    $wasJustSubmitted = $status === 'pending'
        && session('status') === 'Operating expense submitted for approval.';
@endphp

<section class="space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('role.operating-expenses.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="text-sm font-semibold text-emerald-800 hover:underline">← Operating Expenses</a>
            <p class="mt-3 font-mono text-xs font-bold text-slate-500">{{ $expense->expense_code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-950">{{ $expense->title }}</h1>
        </div>
        @if ($canEdit)
            <a href="{{ route('role.operating-expenses.edit', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}"
                class="btn-secondary">Edit expense</a>
        @endif
    </header>

    @if (session('status') && ! $wasJustSubmitted)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('status') }}</div>
    @endif

    <div class="grid gap-5">
        <section class="surface-card p-5 sm:p-6">
            <dl class="grid gap-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Category</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $expense->category?->label ?: $expense->category?->value }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Status</dt>
                    <dd class="mt-2">
                        <span @class([
                            'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-bold ring-1 ring-inset',
                            'bg-emerald-100 text-emerald-900 ring-emerald-200' => $status === 'pending',
                            'bg-emerald-50 text-emerald-800 ring-emerald-200' => $status === 'approved' || $status === 'paid',
                            'bg-amber-100 text-amber-900 ring-amber-200' => $status === 'draft',
                            'bg-rose-50 text-rose-800 ring-rose-200' => $status === 'rejected' || $status === 'cancelled',
                        ])>
                            @if ($status === 'pending')
                                <x-icon name="clock-3" class="h-4 w-4" />
                            @else
                                <x-icon name="check-circle" class="h-4 w-4" />
                            @endif
                            {{ $statusLabel }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Amount</dt>
                    <dd class="mt-1 text-lg font-bold text-slate-950">{{ $currency->format($expense->amount, 0) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Expense date</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $expense->expense_date?->format('M j, Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Payee</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $expense->payee_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Payee reference</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $expense->payee_reference ?: '—' }}</dd>
                </div>
            </dl>

            <div class="mt-6 grid gap-5 border-t border-slate-100 pt-5 lg:grid-cols-2">
                <section class="min-w-0 rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500">Description</h2>
                    <p class="mt-2 whitespace-pre-line leading-6 text-slate-700">{{ $expense->description }}</p>
                </section>

                <section class="min-w-0 rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                <h2 class="font-bold text-slate-950">Supporting documents</h2>
                @if ($expense->media->isNotEmpty())
                    <ul class="mt-3 space-y-2">
                        @foreach ($expense->media as $document)
                            @php
                                $documentSize = (int) ($document->size ?? 0);
                                $documentSizeLabel = $documentSize >= 1048576
                                    ? number_format($documentSize / 1048576, 1).' MB'
                                    : number_format($documentSize / 1024, 0).' KB';
                            @endphp
                            <li class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800">
                                        <x-icon :name="str_starts_with((string) $document->mime_type, 'image/') ? 'image' : 'file-text'" class="h-5 w-5" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block break-all font-semibold text-slate-700">{{ $document->original_filename }}</span>
                                        <span class="block text-xs text-slate-500">{{ $documentSizeLabel }}</span>
                                    </span>
                                </span>
                                @if (\Illuminate\Support\Facades\Storage::disk('private')->exists($document->url))
                                    <a href="{{ route('role.operating-expenses.supporting-document', [
                                        'roleSlug' => request()->route('roleSlug'),
                                        'operatingExpense' => $expense->id,
                                        'media' => $document->id,
                                    ]) }}" class="shrink-0 font-bold text-emerald-800 hover:underline">Download</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2 text-sm text-slate-500">No supporting documents attached.</p>
                @endif
                </section>
            </div>
        </section>

        <aside @class([
            'grid gap-5',
            'sm:grid-cols-2' => ($status === 'draft' && $canCancel) || $wasJustSubmitted,
            'grid-cols-1' => ! (($status === 'draft' && $canCancel) || $wasJustSubmitted),
        ])>
            @if ($status === 'draft' && auth()->user()->can('create operating expenses') && (int) $expense->created_by === (int) auth()->id())
                <section class="rounded-xl border border-sky-200 bg-sky-50 p-4 sm:col-span-2" aria-label="General Support funds available for this expense">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div><p class="text-xs font-semibold text-sky-800">General Support Balance</p><p class="mt-1 font-bold text-sky-950">{{ $currency->format($fundSummary['general_support_balance'], 0) }}</p></div>
                        <div><p class="text-xs font-semibold text-sky-800">Available to Approve</p><p class="mt-1 font-bold text-sky-950">{{ $currency->format($fundSummary['available_to_approve'], 0) }}</p></div>
                        <div><p class="text-xs font-semibold text-sky-800">Requested Expense</p><p class="mt-1 font-bold text-sky-950">{{ $currency->format($expense->amount, 0) }}</p></div>
                    </div>
                    @unless ($expenseFinancials['sufficient'])
                        <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-950">
                            Insufficient General Support Funds. This expense exceeds the available balance by {{ $currency->format(abs($expenseFinancials['remaining']), 0) }}.
                        </p>
                    @endunless
                </section>
            @endif

            @if ($status === 'pending' && auth()->user()->can('review operating expenses'))
                <section class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 sm:col-span-2" aria-label="Current General Support approval capacity">
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div><p class="text-xs font-semibold text-emerald-800">General Support Balance</p><p class="mt-1 font-bold text-emerald-950">{{ $currency->format($fundSummary['general_support_balance'], 0) }}</p></div>
                        <div><p class="text-xs font-semibold text-emerald-800">Available to Approve</p><p class="mt-1 font-bold text-emerald-950">{{ $currency->format($fundSummary['available_to_approve'], 0) }}</p></div>
                        <div><p class="text-xs font-semibold text-emerald-800">Requested Expense</p><p class="mt-1 font-bold text-emerald-950">{{ $currency->format($expense->amount, 0) }}</p></div>
                        <div><p class="text-xs font-semibold text-emerald-800">Remaining if Approved</p><p class="mt-1 font-bold text-emerald-950">{{ $currency->format($expenseFinancials['remaining'], 0) }}</p></div>
                    </div>
                    @unless ($expenseFinancials['sufficient'])
                        <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-950">
                            Insufficient General Support Funds. This approval would exceed the available balance.
                        </p>
                    @endunless
                </section>
            @endif

            @if ($wasJustSubmitted)
                <section class="overflow-hidden rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-emerald-50 to-white shadow-sm sm:col-span-2" role="status" aria-live="polite">
                    <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div class="flex min-w-0 items-center gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white shadow-sm shadow-emerald-900/15">
                                <x-icon name="check" class="h-6 w-6" />
                            </span>
                            <div>
                                <h2 class="text-lg font-bold tracking-tight text-emerald-950">Expense Submitted Successfully</h2>
                                <p class="mt-1 text-sm text-emerald-900/80">Your operating expense has been submitted for Super Admin approval.</p>
                            </div>
                        </div>
                        <dl class="grid shrink-0 gap-4 border-t border-emerald-200 pt-4 sm:grid-cols-2 sm:border-l sm:border-t-0 sm:pl-5 sm:pt-0">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-emerald-800/70">Submitted date</dt>
                                <dd class="mt-1 font-bold text-emerald-950">{{ $expense->submitted_at?->format('M j, Y') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-emerald-800/70">Current status</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-200 px-3 py-1 text-xs font-bold text-emerald-950">
                                        <x-icon name="clock-3" class="h-3.5 w-3.5" /> {{ $statusLabel }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-4 text-sky-950 sm:col-span-2">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-100 text-sky-700">
                        <x-icon name="circle-help" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="text-sm font-bold">What happens next?</h2>
                        <p class="mt-1 text-sm leading-5 text-sky-900">This expense is waiting for Super Admin review. You will receive a notification when it is approved or rejected.</p>
                    </div>
                </section>
            @endif

            @if ($status === 'draft')
                @can('create operating expenses')
                    @if ((int) $expense->created_by === (int) auth()->id())
                        <form method="POST" action="{{ route('role.operating-expenses.submit', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}"
                            class="surface-card p-5">
                            @csrf
                            <h2 class="font-bold text-slate-950">Submit for approval</h2>
                            <p class="mt-1 text-sm text-slate-600">After submission, a Super Admin can approve or reject it.</p>
                            <button type="submit" @disabled(! $expenseFinancials['sufficient'])
                                class="btn-primary mt-4 w-full disabled:cursor-not-allowed disabled:opacity-50">Submit expense</button>
                        </form>
                    @endif
                @endcan
            @endif

            @if ($status === 'pending')
                @can('review operating expenses')
                    @if ((int) $expense->created_by !== (int) auth()->id())
                        <form method="POST" action="{{ route('role.operating-expenses.review', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}"
                            class="surface-card space-y-3 p-5" x-data="{ decision: 'approved' }">
                            @csrf
                            @method('PATCH')
                            <h2 class="font-bold text-slate-950">Review expense</h2>
                            <select name="decision" x-model="decision" class="input-control" required>
                                <option value="approved">Approve</option>
                                <option value="rejected">Reject</option>
                            </select>
                            <textarea name="review_note" rows="3" maxlength="2000" class="input-control" placeholder="Review note; rejection reason is required"></textarea>
                            <button type="submit" :disabled="decision === 'approved' && ! @js($expenseFinancials['sufficient'])"
                                class="btn-primary w-full disabled:cursor-not-allowed disabled:opacity-50">Record decision</button>
                        </form>
                    @else
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            You created this expense and cannot approve or reject it.
                        </div>
                    @endif
                @endcan
            @endif

            @if ($status === 'approved')
                @can('record operating expense payments')
                    <section class="rounded-xl border border-sky-200 bg-sky-50 p-4 sm:col-span-2" aria-label="General Support funds available for payment">
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div><p class="text-xs font-semibold text-sky-800">General Support Balance</p><p class="mt-1 font-bold text-sky-950">{{ $currency->format($fundSummary['general_support_balance'], 0) }}</p></div>
                            <div><p class="text-xs font-semibold text-sky-800">Available to Approve</p><p class="mt-1 font-bold text-sky-950">{{ $currency->format($fundSummary['available_to_approve'], 0) }}</p></div>
                            <div><p class="text-xs font-semibold text-sky-800">Approved Expense</p><p class="mt-1 font-bold text-sky-950">{{ $currency->format($expense->amount, 0) }}</p></div>
                        </div>
                        @unless ($expenseFinancials['payment_sufficient'])
                            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-950">Insufficient General Support Funds. Current approved reservations exceed available funds.</p>
                        @endunless
                    </section>
                    <form method="POST" enctype="multipart/form-data"
                        action="{{ route('role.operating-expenses.payment', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}"
                        class="surface-card space-y-3 p-5">
                        @csrf
                        <h2 class="font-bold text-slate-950">Record external payment</h2>
                        <p class="mt-1 text-sm text-slate-600">The Foundation makes the real payment outside the system.</p>
                        <label class="field-label" for="paid-amount">Actual paid amount</label>
                        <input id="paid-amount" name="amount" type="text" inputmode="numeric" required readonly
                            value="{{ (int) $expense->amount }}" aria-describedby="paid-amount-help"
                            class="input-control bg-slate-50 font-semibold tabular-nums">
                        <p id="paid-amount-help" class="text-xs text-slate-500">The amount is fixed to the approved expense amount.</p>
                        <label class="field-label" for="payment-method">Payment method</label>
                        <select id="payment-method" name="payment_method" required class="input-control">
                            @foreach ($paymentMethods as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <label class="field-label" for="payment-date">Payment date</label>
                        <input id="payment-date" name="payment_date" type="date" required value="{{ today()->toDateString() }}" class="input-control">
                        <label class="field-label" for="transaction-reference">Transaction reference</label>
                        <input id="transaction-reference" name="transaction_reference" type="text" maxlength="255" class="input-control">
                        <label class="field-label" for="payment-provider">Provider / account</label>
                        <input id="payment-provider" name="payment_provider" type="text" maxlength="255" class="input-control">
                        <label class="field-label" for="payment-proof">Payment proof / receipt</label>
                        <input id="payment-proof" name="payment_proof" type="file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="input-control">
                        <textarea name="notes" rows="2" maxlength="2000" class="input-control" placeholder="Optional payment notes"></textarea>
                        <button type="submit" @disabled(! $expenseFinancials['payment_sufficient'])
                            class="btn-primary w-full disabled:cursor-not-allowed disabled:opacity-50">Record payment</button>
                    </form>
                @endcan
            @endif

            @if ($canCancel)
                <form method="POST" action="{{ route('role.operating-expenses.cancel', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}"
                    @class(['surface-card p-5', 'sm:col-span-2' => $wasJustSubmitted])>
                    @csrf
                    @method('PATCH')
                    <h2 class="font-bold text-slate-950">Cancel expense</h2>
                    <textarea name="cancel_note" rows="2" maxlength="2000" class="input-control mt-3" placeholder="Optional cancellation note"></textarea>
                    <button type="submit" class="mt-3 w-full rounded-lg border border-rose-300 px-4 py-2 text-sm font-bold text-rose-700 hover:bg-rose-50">Cancel expense</button>
                </form>
            @endif
        </aside>
    </div>

    @if ($expense->reviews->isNotEmpty())
        <section class="surface-card p-5">
            <h2 class="font-bold text-slate-950">Review history</h2>
            <ol class="mt-4 space-y-3">
                @foreach ($expense->reviews as $review)
                    <li class="rounded-lg border border-slate-200 px-4 py-3">
                        <p class="text-sm font-bold text-slate-900">{{ \Illuminate\Support\Str::headline($review->decision) }}</p>
                        @if ($review->review_note)<p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $review->review_note }}</p>@endif
                        <p class="mt-1 text-xs text-slate-500">{{ $review->reviewer?->name }} · {{ $review->reviewed_at?->format('M j, Y g:i A') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($expense->payment)
        <section class="surface-card p-5">
            <h2 class="font-bold text-slate-950">Payment record</h2>
            <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                <div><dt class="text-xs text-slate-500">Paid amount</dt><dd class="font-bold text-slate-900">{{ $currency->format($expense->payment->amount, 0) }}</dd></div>
                <div><dt class="text-xs text-slate-500">Payment date</dt><dd class="font-semibold text-slate-900">{{ $expense->payment->payment_date?->format('M j, Y') }}</dd></div>
                <div><dt class="text-xs text-slate-500">Method</dt><dd class="font-semibold text-slate-900">{{ $expense->payment->method_label }}</dd></div>
                <div><dt class="text-xs text-slate-500">Transaction reference</dt><dd class="font-mono text-slate-900">{{ $expense->payment->transaction_reference ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Recorded by</dt><dd class="font-semibold text-slate-900">{{ $expense->payment->recorder?->name }}</dd></div>
            </dl>
            @if ($expense->payment->media->isNotEmpty())
                <div class="mt-4 space-y-2">
                    @foreach ($expense->payment->media as $proof)
                        <a href="{{ route('role.operating-expenses.document', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id, 'media' => $proof->id]) }}"
                            class="block rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold text-emerald-800 hover:bg-emerald-50">
                            Download payment proof: {{ $proof->original_filename }}
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</section>
@endsection
