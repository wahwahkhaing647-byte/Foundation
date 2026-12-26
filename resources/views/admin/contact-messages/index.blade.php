@extends('layouts.app')

@section('title', 'Contact Messages')
@section('description', 'Review submitted contact inquiries.')

@section('content')
<section class="space-y-5" aria-labelledby="contact-messages-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <h1 id="contact-messages-heading" class="text-xl font-semibold text-slate-900">Contact Messages</h1>
        <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to dashboard</a>
    </div>

    <form method="GET"
        action="{{ route('role.contact-messages.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
        <label class="min-w-0 text-sm font-medium text-slate-700">
            Search sender
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                class="input-control mt-1 w-full" placeholder="Name or email">
        </label>
        <label class="min-w-0 text-sm font-medium text-slate-700">
            Status
            <select name="status_id" class="input-control mt-1 w-full">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $status->id)>
                        {{ $status->label ?? $status->value }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="min-w-0 text-sm font-medium text-slate-700">
            From
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input-control mt-1 w-full">
        </label>
        <label class="min-w-0 text-sm font-medium text-slate-700">
            To
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input-control mt-1 w-full">
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('role.contact-messages.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @if ($messages->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <caption class="sr-only">Submitted contact messages</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Sender</th>
                            <th scope="col" class="px-4 py-3">Email</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Submitted</th>
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($messages as $contactMessage)
                            @php
                                $senderName = $contactMessage->user?->name
                                    ?: $contactMessage->visitor_name
                                    ?: 'Unknown sender';
                                $senderEmail = $contactMessage->user?->email
                                    ?: $contactMessage->visitor_email
                                    ?: 'Not provided';
                                $statusKey = $contactMessage->status?->key;
                                $statusLabel = $contactMessage->status?->label
                                    ?? $contactMessage->status?->value
                                    ?? 'Unknown';
                            @endphp
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-800">{{ $senderName }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ $senderEmail }}</td>
                                <td class="px-4 py-4">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-sky-100 text-sky-800' => $statusKey === 'new',
                                        'bg-amber-100 text-amber-800' => $statusKey === 'in-progress',
                                        'bg-violet-100 text-violet-800' => $statusKey === 'reviewed',
                                        'bg-slate-100 text-slate-700' => $statusKey === 'closed',
                                        'bg-slate-100 text-slate-700' => ! in_array($statusKey, ['new', 'in-progress', 'reviewed', 'closed'], true),
                                    ])>{{ $statusLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                    {{ $contactMessage->created_at?->format('Y-m-d H:i') }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('role.contact-messages.show', [
                                            'roleSlug' => request()->route('roleSlug'),
                                            'contactMessage' => $contactMessage->id,
                                        ]) }}"
                                        class="inline-flex min-h-8 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50"
                                        aria-label="View contact message" title="View">
                                        View
                                        <x-icon name="eye" class="h-3.5 w-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($messages->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $messages->links('vendor.pagination.default') }}
                </div>
            @endif
        @else
            <p class="px-5 py-10 text-center text-sm text-slate-500">No contact messages match these filters.</p>
        @endif
    </div>
</section>
@endsection
