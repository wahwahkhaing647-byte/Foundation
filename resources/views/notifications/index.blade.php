@extends(request()->routeIs('role.notifications.*') ? 'layouts.app' : 'layouts.public')

@php
    $roleWorkspace = request()->routeIs('role.notifications.*');
    $indexRoute = $roleWorkspace ? 'role.notifications.index' : 'notifications.index';
    $markAllRoute = $roleWorkspace ? 'role.notifications.read-all' : 'notifications.read-all';
    $clearReadRoute = $roleWorkspace ? 'role.notifications.clear-read' : 'notifications.clear-read';
    $routeParameters = $roleWorkspace
        ? ['roleSlug' => request()->route('roleSlug')]
        : [];
    $allUrl = route($indexRoute, $routeParameters + ['filter' => 'all']);
    $unreadUrl = route($indexRoute, $routeParameters + ['filter' => 'unread']);
    $markAllUrl = route($markAllRoute, $routeParameters);
@endphp

@section('title', 'Notifications')
@section('description', 'Your latest account updates.')

@section('content')
<section class="mx-auto min-h-[calc(100vh-4.5rem)] max-w-4xl space-y-5 px-4 py-8 sm:px-6 sm:py-10"
    aria-labelledby="notifications-heading">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="notifications-heading" class="text-xl font-bold text-slate-900">Notifications</h2>
            <p class="mt-1 text-sm text-slate-600">Updates about your Foundation account.</p>
        </div>
        <span class="w-fit rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
            {{ number_format($unreadCount) }} unread
        </span>
    </div>

    <div class="flex flex-col gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-center sm:justify-between">
        <nav class="flex w-fit rounded-xl bg-slate-100 p-1" aria-label="Notification filters">
            <a href="{{ $allUrl }}"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-semibold transition',
                    'bg-white text-emerald-900 shadow-sm' => $filter === 'all',
                    'text-slate-600 hover:text-slate-900' => $filter !== 'all',
                ])
                @if ($filter === 'all') aria-current="page" @endif>
                All
            </a>
            <a href="{{ $unreadUrl }}"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-semibold transition',
                    'bg-white text-emerald-900 shadow-sm' => $filter === 'unread',
                    'text-slate-600 hover:text-slate-900' => $filter !== 'unread',
                ])
                @if ($filter === 'unread') aria-current="page" @endif>
                Unread
            </a>
        </nav>

        <div class="flex flex-wrap items-center gap-2">
            @if ($unreadCount > 0)
                <form method="POST" action="{{ $markAllUrl }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="filter" value="{{ $filter }}">
                    <button type="submit"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-900 transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                        Mark all as read
                    </button>
                </form>
            @endif
            @if ($readCount > 0)
                <form method="POST" action="{{ route($clearReadRoute, $routeParameters) }}"
                    onsubmit="return confirm('Delete all read notifications? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="filter" value="{{ $filter }}">
                    <button type="submit"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2">
                        Clear read
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $notification)
            @php
                $event = (string) data_get($notification->data, 'event', class_basename($notification->type));
                $categorySource = strtolower($event.' '.$notification->type);
                $category = match (true) {
                    str_contains($categorySource, 'assistance') => 'Assistance',
                    str_contains($categorySource, 'donation'), str_contains($categorySource, 'payment') => 'Donations & payments',
                    str_contains($categorySource, 'contact') => 'Contact',
                    str_contains($categorySource, 'role') => 'Role applications',
                    default => 'Account',
                };
                $typeLabel = \Illuminate\Support\Str::headline(str_replace(['.', '_'], ' ', $event));
                $approvedRole = match ($notification->type) {
                    \App\Notifications\AssistanceAdminApprovedNotification::class => 'Assistance Admin',
                    \App\Notifications\FundManagerApprovedNotification::class => 'Fund Manager',
                    default => null,
                };
                $directRoleAssignment = $notification->type === \App\Notifications\RoleAssignmentUpdatedNotification::class;
                $roleAccessNotification = $approvedRole !== null || $directRoleAssignment;
                $notificationKey = (string) $notification->id;
                $actionUrl = $safeActionUrls[$notificationKey] ?? null;
                $isLegacyRoleRefresh = isset($legacyRoleRefreshes[$notificationKey]);
                $roleAssignmentChangeId = data_get($notification->data, 'role_assignment_change_id');
                $roleAssignmentStatus = filled($roleAssignmentChangeId)
                    ? data_get(
                        $roleAssignmentStatuses,
                        $roleAssignmentChangeId,
                        \App\Models\RoleAssignmentChange::STATUS_SUPERSEDED
                    )
                    : data_get($notification->data, 'role_assignment_status');
                $pendingRoleAssignmentChange = filled($roleAssignmentChangeId)
                    && $roleAssignmentStatus === \App\Models\RoleAssignmentChange::STATUS_PENDING;
                $actionMethod = $isLegacyRoleRefresh
                    ? 'GET'
                    : data_get($notification->data, 'action_method', $roleAccessNotification ? 'POST' : 'GET');
                $showRoleAction = $roleAccessNotification
                    && in_array($actionMethod, ['GET', 'POST'], true)
                    && filled($actionUrl)
                    && (! filled($roleAssignmentChangeId) || $pendingRoleAssignmentChange);
                $showGetAction = ! $roleAccessNotification && $actionMethod === 'GET' && filled($actionUrl);
                $readAction = $roleWorkspace
                    ? route('role.notifications.read', [
                        'roleSlug' => request()->route('roleSlug'),
                        'notification' => $notification->id,
                    ])
                    : route('notifications.read', $notification->id);
            @endphp

            <article @class([
                'rounded-2xl border p-5 shadow-sm transition',
                'border-emerald-200 bg-emerald-50/20' => $notification->unread(),
                'border-slate-200 bg-white' => $notification->read(),
            ])>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 gap-3">
                        <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800">
                            <x-icon name="bell" class="h-5 w-5" />
                            @if ($notification->unread())
                                <span class="absolute -right-1 -top-1 h-3 w-3 rounded-full border-2 border-white bg-emerald-600"
                                    aria-label="Unread notification"></span>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-slate-900">
                                    {{ data_get($notification->data, 'title') ?: 'Notification' }}
                                </h3>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700">
                                    {{ $category }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ data_get($notification->data, 'message') }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-400">
                                <span>{{ $typeLabel }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <time datetime="{{ $notification->created_at?->toIso8601String() }}">
                                    {{ $notification->created_at?->diffForHumans() }}
                                </time>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2 sm:pl-4">
                        @if ($showRoleAction)
                            <div x-data="{ confirmRelogin: false }" @keydown.escape.window="confirmRelogin = false">
                                <button type="button" @click="confirmRelogin = true"
                                    aria-haspopup="dialog"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                    {{ $pendingRoleAssignmentChange ? 'Review role change' : 'View action' }}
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
                                            @if ($pendingRoleAssignmentChange)
                                                Confirm your role change
                                            @elseif ($approvedRole)
                                                Log in to your {{ $approvedRole }} account
                                            @else
                                                Log in to your updated account
                                            @endif
                                        </h2>
                                        <p id="role-approval-description-{{ $notification->id }}"
                                            class="mt-2 text-sm leading-6 text-slate-600">
                                            @if ($pendingRoleAssignmentChange)
                                                Confirm to replace your current role. You will be logged out and can log in to the new workspace.
                                            @elseif ($approvedRole)
                                                To access the {{ $approvedRole }} Dashboard, log out now. You will be redirected to the login page.
                                            @else
                                                Your role assignments have changed. Log out and log in again to refresh your access.
                                            @endif
                                        </p>
                                        <div class="mt-6 flex justify-end gap-3">
                                            <button type="button" @click="confirmRelogin = false"
                                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                                Cancel
                                            </button>
                                            @if ($actionMethod === 'POST')
                                                <form method="POST" action="{{ $actionUrl }}">
                                                    @csrf
                                                    <input type="hidden" name="reauthenticate" value="1">
                                                    <button type="submit"
                                                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                                        {{ $pendingRoleAssignmentChange ? 'Confirm and continue' : 'Log out and continue' }}
                                                    </button>
                                                </form>
                                            @else
                                                <a href="{{ $actionUrl }}"
                                                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                                    Log out and continue
                                                </a>
                                            @endif
                                        </div>
                                    </section>
                                </div>
                            </div>
                        @elseif ($showGetAction)
                            <a href="{{ $actionUrl }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923]">
                                View action
                            </a>
                        @endif

                        @if ($notification->unread())
                            <form method="POST" action="{{ $readAction }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="filter" value="{{ $filter }}">
                                <input type="hidden" name="page" value="{{ $notifications->currentPage() }}">
                                <button type="submit"
                                    class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                    Mark as read
                                </button>
                            </form>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">Read</span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-800">
                    <x-icon name="bell" class="h-6 w-6" />
                </span>
                @if ($filter === 'unread')
                    <h3 class="mt-4 font-semibold text-slate-900">You are all caught up</h3>
                    <p class="mt-1 text-sm text-slate-500">There are no unread notifications.</p>
                @else
                    <h3 class="mt-4 font-semibold text-slate-900">No notifications yet</h3>
                    <p class="mt-1 text-sm text-slate-500">New account updates will appear here.</p>
                @endif
            </div>
        @endforelse
    </div>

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
