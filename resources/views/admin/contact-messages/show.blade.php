@extends('layouts.app')

@section('title', 'Contact Message')
@section('description', 'Review submitted contact message details.')

@section('content')
@php
    $senderName = $contactMessage->user?->name
        ?: $contactMessage->visitor_name
        ?: 'Unknown sender';
    $senderEmail = $contactMessage->user?->email
        ?: $contactMessage->visitor_email
        ?: 'Not provided';
@endphp

<section class="space-y-5" aria-labelledby="contact-message-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Contact Message</p>
            <h1 id="contact-message-heading" class="mt-1 text-xl font-semibold text-slate-900">
                Message details
            </h1>
        </div>
        <a href="{{ route('role.contact-messages.index', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to contact messages</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Message</h2>
            <p class="mt-4 whitespace-pre-wrap text-sm leading-7 text-slate-800">{{ $contactMessage->message }}</p>
        </article>

        <aside class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Sender information</h2>
                <dl class="mt-3 space-y-3">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Name</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $senderName }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Email</dt>
                        <dd class="mt-1 break-words text-sm text-slate-700">{{ $senderEmail }}</dd>
                    </div>
                    @if ($contactMessage->user)
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Associated account</dt>
                            <dd class="mt-1">
                                @can('manage users')
                                    <a href="{{ route('role.users.show', [
                                            'roleSlug' => request()->route('roleSlug'),
                                            'user' => $contactMessage->user->id,
                                        ]) }}"
                                        class="text-sm font-semibold text-emerald-700 hover:text-emerald-900">
                                        View user {{ $contactMessage->user->id }}
                                    </a>
                                @else
                                    <span class="text-sm text-slate-700">User #{{ $contactMessage->user->id }}</span>
                                @endcan
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            <dl class="space-y-3 border-t border-slate-100 pt-4">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Status</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $contactMessage->status?->label ?? $contactMessage->status?->value ?? 'Unknown' }}
                    </dd>
                </div>
                @if ($contactMessage->reviewed_at)
                    <div>
                        <dt class="text-xs font-medium text-slate-500">First reviewed</dt>
                        <dd class="mt-1 text-sm text-slate-700">
                            {{ $contactMessage->reviewed_at->format('Y-m-d H:i:s') }}
                            @if ($contactMessage->reviewer)
                                <span class="block text-xs text-slate-500">by {{ $contactMessage->reviewer->name }}</span>
                            @endif
                        </dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs font-medium text-slate-500">Submitted</dt>
                    <dd class="mt-1 text-sm text-slate-700">
                        {{ $contactMessage->created_at?->format('Y-m-d H:i:s') }}
                    </dd>
                </div>
            </dl>

            @can('update', $contactMessage)
                @if ($contactMessage->status?->key !== 'closed' && $validNextStatuses->isNotEmpty())
                    <form method="POST"
                        action="{{ route('role.contact-messages.status.update', [
                            'roleSlug' => request()->route('roleSlug'),
                            'contactMessage' => $contactMessage->id,
                        ]) }}"
                        class="space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        @method('PATCH')
                        <label for="contact-message-status" class="block text-sm font-semibold text-slate-700">
                            Update status
                        </label>
                        <select id="contact-message-status" name="status_id" required class="input-control w-full">
                            <option value="">Select next status</option>
                            @foreach ($validNextStatuses as $status)
                                <option value="{{ $status->id }}" @selected((string) old('status_id') === (string) $status->id)>
                                    {{ $status->label ?? $status->value }}
                                </option>
                            @endforeach
                        </select>
                        @error('status_id')
                            <p class="text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="btn-primary w-full">Update status</button>
                    </form>
                @elseif ($contactMessage->status?->key === 'closed')
                    <p class="border-t border-slate-100 pt-4 text-xs font-medium text-slate-500">
                        This message is closed and cannot be reopened.
                    </p>
                @endif
            @endcan
        </aside>
    </div>
</section>
@endsection
