@extends('layouts.public')

@section('title', 'Notifications')
@section('description', 'Your latest account updates.')

@section('content')
<section class="mx-auto min-h-[calc(100vh-4.5rem)] max-w-4xl space-y-4 px-4 py-8 sm:px-6 sm:py-10"
    aria-labelledby="notifications-heading">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h2 id="notifications-heading" class="text-xl font-bold text-slate-900">Notifications</h2>
            <p class="mt-1 text-sm text-slate-600">Updates about your Foundation account.</p>
        </div>
        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
            {{ number_format(auth()->user()->unreadNotifications()->count()) }} unread
        </span>
    </div>

    @forelse ($notifications as $notification)
    <article @class([ 'rounded-2xl border bg-white p-5 shadow-sm' , 'border-emerald-200'=> $notification->unread(),
        'border-slate-200' => $notification->read(),
        ])>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex gap-3">
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800">
                    <x-icon name="bell" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="font-semibold text-slate-900">{{ data_get($notification->data, 'title', 'Notification')
                        }}</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">{{ data_get($notification->data, 'message') }}</p>
                    <p class="mt-2 text-xs text-slate-400">{{ $notification->created_at?->diffForHumans() }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-3 sm:pl-4">
                @php
                    $approvedRole = match ($notification->type) {
                        \App\Notifications\AssistanceAdminApprovedNotification::class => 'Assistance Admin',
                        \App\Notifications\FundManagerApprovedNotification::class => 'Fund Manager',
                        default => null,
                    };
                    $roleApprovalNotification = $approvedRole !== null;
                    $actionUrl = data_get($notification->data, 'action_url');
                    $actionMethod = data_get($notification->data, 'action_method', $roleApprovalNotification ? 'POST' : 'GET');
                    if ($roleApprovalNotification && $actionUrl === route('login')) {
                        $actionUrl = route('logout');
                    }
                @endphp
                @if ($roleApprovalNotification && $actionUrl && $actionMethod === 'POST')
                    <div x-data="{ confirmRelogin: false }" @keydown.escape.window="confirmRelogin = false">
                        <button type="button" @click="confirmRelogin = true"
                            aria-haspopup="dialog"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            View action
                        </button>
                        <div x-cloak x-show="confirmRelogin" x-transition
                            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/50 p-4"
                            @click.self="confirmRelogin = false">
                            <section role="dialog" aria-modal="true"
                                aria-labelledby="role-approval-title-{{ $notification->id }}"
                                aria-describedby="role-approval-description-{{ $notification->id }}"
                                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                                <h2 id="role-approval-title-{{ $notification->id }}"
                                    class="text-lg font-bold text-slate-900">
                                    Log in to your {{ $approvedRole }} account
                                </h2>
                                <p id="role-approval-description-{{ $notification->id }}"
                                    class="mt-2 text-sm leading-6 text-slate-600">
                                    To access the {{ $approvedRole }} Dashboard, log out now. You will be redirected to the login page.
                                </p>
                                <div class="mt-6 flex justify-end gap-3">
                                    <button type="button" @click="confirmRelogin = false"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                        Cancel
                                    </button>
                                    <form method="{{ $actionMethod }}" action="{{ $actionUrl }}">
                                        @csrf
                                        <input type="hidden" name="reauthenticate" value="1">
                                        <button type="submit"
                                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                            Log out and continue 
                                        </button>
                                    </form>
                                </div>
                            </section>
                        </div>
                    </div>
                @elseif ($actionUrl)
                    <a href="{{ $actionUrl }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923]">
                        View action
                    </a>
                @endif
                @if ($notification->unread())
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="page" value="{{ $notifications->currentPage() }}">
                    <button type="submit"
                        class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50">
                        Mark as read
                    </button>
                </form>
                @else
                <span class="text-xs font-medium text-slate-400">Read</span>
                @endif
            </div>
        </div>
    </article>
    @empty
    <div class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-800">
            <x-icon name="bell" class="h-6 w-6" />
        </span>
        <h3 class="mt-4 font-semibold text-slate-900">You are all caught up</h3>
        <p class="mt-1 text-sm text-slate-500">New account updates will appear here.</p>
    </div>
    @endforelse

    @if ($notifications->hasPages())
    <div class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500">
            Showing {{ $notifications->firstItem() }} to {{ $notifications->lastItem() }} of {{ $notifications->total() }} notifications
        </p>
        {{ $notifications->links('vendor.pagination.default') }}
    </div>
    @endif
</section>
@endsection
