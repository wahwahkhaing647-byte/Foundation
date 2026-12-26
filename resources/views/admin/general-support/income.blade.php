@extends('layouts.app')
@inject('currency', 'App\Services\CurrencyService')

@section('title', 'General Support Income')
@section('description', 'Verified donation allocations assigned to the General Support Fund.')

@section('content')
<div class="space-y-5 rounded-2xl bg-[#f4f7f5] p-4 sm:p-6">
    <header class="rounded-2xl bg-gradient-to-r from-emerald-50 via-white to-sky-50 p-5 sm:p-7">
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-800">General Support Fund</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-950">Income</h1>
        <p class="mt-2 text-sm text-slate-600">Verified donation payment allocations recorded in immutable payment snapshots.</p>
    </header>

    <section class="grid gap-3 sm:grid-cols-3" aria-label="General Support totals">
        @foreach ([['Total General Support Income', 'general_support_income'], ['Total Paid Operating Expenses', 'paid_operating_expenses'], ['Available General Support Balance', 'general_support_balance']] as [$label, $key])
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-xl font-bold tabular-nums text-slate-900">{{ $currency->format($summary[$key]) }}</p>
            </article>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4" aria-label="Filter General Support income">
            <div>
                <label for="income-from" class="field-label">Verified from</label>
                <input id="income-from" class="input-control" type="date" name="from" value="{{ $filters['from'] }}">
            </div>
            <div>
                <label for="income-to" class="field-label">Verified to</label>
                <input id="income-to" class="input-control" type="date" name="to" value="{{ $filters['to'] }}">
            </div>
            <button class="inline-flex min-h-10 items-center rounded-lg bg-[#123f35] px-4 text-sm font-semibold text-white hover:bg-[#0d332b]">Apply dates</button>
            @if ($filters['from'] || $filters['to'])
                <a class="text-sm font-semibold text-emerald-800 hover:underline" href="{{ route('role.general-support.income', ['roleSlug' => request()->route('roleSlug')]) }}">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Donation reference</th><th class="px-4 py-3">Donor</th><th class="px-4 py-3">Verified</th><th class="px-4 py-3 text-right">Allocation</th><th class="px-4 py-3 text-right">General Support amount</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ $payment->donation?->donation_code ?? 'Donation '.$payment->donation_id }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                @if (auth()->user()->can('manage users') && $payment->donation?->user)
                                    <span class="block font-medium text-slate-800">{{ $payment->donation->user->name }}</span>
                                    <span class="text-xs">{{ $payment->donation->user->email }}</span>
                                @else
                                    Donor details restricted
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $payment->verified_at?->format('M j, Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-slate-700">{{ $payment->general_support_percentage }}%</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-emerald-800">{{ $currency->format($payment->general_support_amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">No verified General Support allocations match these dates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $payments->links() }}</div>
    </section>
</div>
@endsection
