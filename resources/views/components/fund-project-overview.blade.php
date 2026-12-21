@props([
    'projects' => [],
    'showFunds' => true,
    'showActivity' => false,
    'canViewDonations' => false,
    'canViewAssistance' => false,
])

@inject('currency', 'App\Services\CurrencyService')

@php
    $columnCount = 1
        + ($showFunds ? 4 : 0)
        + ($showActivity && $canViewDonations ? 1 : 0)
        + ($showActivity && $canViewAssistance ? 1 : 0)
        + ($showActivity ? 1 : 0);
@endphp

<div class="overflow-x-auto">
    <table class="w-full min-w-[48rem] text-left">
        <thead class="border-b border-slate-100 bg-slate-50/70 text-[10px] font-semibold uppercase tracking-wide text-slate-500">
            <tr>
                <th scope="col" class="px-4 py-2.5">Project</th>
                @if ($showFunds)
                    <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Verified donation income</th>
                    <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Assistance paid</th>
                    <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Reserved funds</th>
                    <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Available balance</th>
                @endif
                @if ($showActivity && $canViewDonations)
                    <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Donation count</th>
                @endif
                @if ($showActivity && $canViewAssistance)
                    <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Assistance applications</th>
                @endif
                @if ($showActivity)
                    <th scope="col" class="px-4 py-2.5 text-right">Status</th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($projects as $project)
                <tr class="transition-colors hover:bg-emerald-50/30">
                    <th scope="row" class="min-w-[14rem] px-4 py-2.5 text-left text-[11px] font-medium text-slate-800">
                        <span class="block truncate">{{ $project['name'] }}</span>
                    </th>
                    @if ($showFunds)
                        <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] font-medium tabular-nums text-slate-700">
                            {{ $currency->format($project['donation_amount'] ?? 0, 0) }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] font-medium tabular-nums text-slate-700">
                            {{ $currency->format($project['paid_assistance'] ?? 0, 0) }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] font-medium tabular-nums text-slate-700">
                            {{ $currency->format($project['reserved_assistance'] ?? 0, 0) }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] font-medium tabular-nums text-slate-700">
                            {{ $currency->format($project['available_balance'] ?? 0, 0) }}
                        </td>
                    @endif
                    @if ($showActivity && $canViewDonations)
                        <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] text-slate-600">
                            {{ number_format($project['donation_count'] ?? 0) }}
                            {{ ($project['donation_count'] ?? 0) === 1 ? 'donation' : 'donations' }}
                        </td>
                    @endif
                    @if ($showActivity && $canViewAssistance)
                        <td class="whitespace-nowrap px-3 py-2.5 text-right text-[11px] text-slate-600">
                            {{ number_format($project['application_count'] ?? 0) }}
                            {{ ($project['application_count'] ?? 0) === 1 ? 'application' : 'applications' }}
                        </td>
                    @endif
                    @if ($showActivity)
                        <td class="whitespace-nowrap px-4 py-2.5 text-right">
                            <span @class([
                                'inline-flex rounded-full px-2 py-1 text-[9px] font-semibold',
                                'bg-emerald-100 text-emerald-800' => ($project['status_key'] ?? '') === 'active',
                                'bg-amber-100 text-amber-800' => ($project['status_key'] ?? '') === 'pending',
                                'bg-slate-100 text-slate-700' => ! in_array($project['status_key'] ?? '', ['active', 'pending'], true),
                            ])>
                                {{ $project['status_label'] ?? 'Unknown' }}
                            </span>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $columnCount }}" class="px-4 py-8 text-center text-xs text-slate-500">
                        No projects are available.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
