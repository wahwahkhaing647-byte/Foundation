<?php

namespace App\Http\Controllers\Web;

use App\Contracts\RoleAssignmentInterface;
use App\Models\RoleAssignmentChange;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InAppNotificationController
{
    public function __construct(
        private readonly RoleAssignmentInterface $roleAssignments
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $filter = $this->validFilter($request->query('filter')) ?? 'all';
        $query = $user->notifications()
            ->latest('created_at')
            ->orderByDesc('id');

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate(10)->withQueryString();
        $roleAssignmentChangeIds = $notifications->getCollection()
            ->map(static fn (DatabaseNotification $notification): mixed => data_get(
                $notification->data,
                'role_assignment_change_id'
            ))
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();
        $roleAssignmentStatuses = $roleAssignmentChangeIds->isEmpty()
            ? []
            : RoleAssignmentChange::query()
                ->where('user_id', $user->getKey())
                ->whereIn('id', $roleAssignmentChangeIds)
                ->pluck('status', 'id')
                ->all();
        $safeActionUrls = [];
        $legacyRoleRefreshes = [];

        foreach ($notifications as $notification) {
            $notificationKey = (string) $notification->getKey();
            $storedActionUrl = data_get($notification->data, 'action_url');

            if ($this->isLegacyRoleLogout($notification, $storedActionUrl)) {
                $safeActionUrls[$notificationKey] = URL::signedRoute(
                    'role-assignment.refresh',
                    ['user' => $user->getKey()]
                );
                $legacyRoleRefreshes[$notificationKey] = true;
                continue;
            }

            $safeActionUrls[$notificationKey] = $this->safeActionUrl($storedActionUrl);
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'filter' => $filter,
            'unreadCount' => $user->unreadNotifications()->count(),
            'readCount' => $this->clearableReadNotifications($user)->count(),
            'safeActionUrls' => $safeActionUrls,
            'legacyRoleRefreshes' => $legacyRoleRefreshes,
            'roleAssignmentStatuses' => $roleAssignmentStatuses,
        ]);
    }

    public function markAsRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $user
            ->notifications()
            ->whereKey($request->route('notification'))
            ->firstOrFail()
            ->markAsRead();

        return redirect()
            ->to($this->notificationIndexUrl($request, preservePage: true))
            ->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->to($this->notificationIndexUrl($request, preservePage: false))
            ->with('success', 'All notifications marked as read.');
    }

    public function clearRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $this->clearableReadNotifications($user)->delete();

        return redirect()
            ->to($this->notificationIndexUrl($request, preservePage: false))
            ->with('success', 'Read notifications cleared. Pending role changes were kept.');
    }

    public function confirmRoleChange(
        Request $request,
        RoleAssignmentChange $roleAssignmentChange
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        try {
            $this->roleAssignments->confirmRoleAssignmentChange(
                $user,
                $roleAssignmentChange
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        $this->markRoleAssignmentNotificationConfirmed(
            $user,
            (int) $roleAssignmentChange->getKey()
        );

        return $this->logoutAndRedirectToLogin($request);
    }

    public function refreshRoleAccess(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->is($user), 403);

        return $this->logoutAndRedirectToLogin($request);
    }

    private function logoutAndRedirectToLogin(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function notificationIndexUrl(Request $request, bool $preservePage): string
    {
        $isRoleWorkspace = $request->routeIs('role.notifications.*');
        $routeName = $isRoleWorkspace
            ? 'role.notifications.index'
            : 'notifications.index';
        $routeParameters = $isRoleWorkspace
            ? ['roleSlug' => $request->route('roleSlug')]
            : [];

        $filter = $this->validFilter($request->input('filter', $request->query('filter')));
        if ($filter !== null) {
            $routeParameters['filter'] = $filter;
        }

        if ($preservePage) {
            $page = max(1, $request->integer('page', 1));
            if ($page > 1) {
                $routeParameters['page'] = $page;
            }
        }

        return route($routeName, $routeParameters);
    }

    private function validFilter(mixed $filter): ?string
    {
        return is_string($filter) && in_array($filter, ['all', 'unread'], true)
            ? $filter
            : null;
    }

    private function safeActionUrl(mixed $url): ?string
    {
        if (
            ! is_string($url)
            || trim($url) === ''
            || str_contains($url, '\\')
            || preg_match('/[\x00-\x20\x7f]/', $url) === 1
        ) {
            return null;
        }

        $target = parse_url($url);
        if ($target === false || isset($target['user']) || isset($target['pass'])) {
            return null;
        }

        if (! isset($target['host'])) {
            return str_starts_with($url, '/') && ! str_starts_with($url, '//')
                ? $url
                : null;
        }

        $origin = parse_url(url('/'));

        if (
            $origin === false
            || ! isset($origin['host'])
            || strtolower($target['host']) !== strtolower($origin['host'])
            || strtolower($target['scheme'] ?? '') !== strtolower($origin['scheme'] ?? '')
            || ($target['port'] ?? null) !== ($origin['port'] ?? null)
        ) {
            return null;
        }

        return $url;
    }

    private function isLegacyRoleLogout(
        DatabaseNotification $notification,
        mixed $url
    ): bool {
        $roleNotificationTypes = [
            \App\Notifications\AssistanceAdminApprovedNotification::class,
            \App\Notifications\FundManagerApprovedNotification::class,
            \App\Notifications\RoleAssignmentUpdatedNotification::class,
        ];

        if (
            ! in_array($notification->type, $roleNotificationTypes, true)
            || data_get($notification->data, 'action_method', 'POST') !== 'POST'
            || ! is_string($url)
        ) {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH);

        return in_array($path, [
            parse_url(route('logout'), PHP_URL_PATH),
            parse_url(route('login'), PHP_URL_PATH),
        ], true);
    }

    private function markRoleAssignmentNotificationConfirmed(User $user, int $changeId): void
    {
        $user->notifications()
            ->where('data->role_assignment_change_id', $changeId)
            ->get()
            ->each(function (DatabaseNotification $notification): void {
                $data = $notification->data;
                $data['role_assignment_status'] = RoleAssignmentChange::STATUS_CONFIRMED;

                $notification->forceFill([
                    'data' => $data,
                    'read_at' => $notification->read_at ?? now(),
                ])->save();
            });
    }

    private function clearableReadNotifications(User $user)
    {
        $pendingChangeIds = RoleAssignmentChange::query()
            ->where('user_id', $user->getKey())
            ->where('status', RoleAssignmentChange::STATUS_PENDING)
            ->pluck('id');
        $query = $user->readNotifications();

        if ($pendingChangeIds->isNotEmpty()) {
            $query->where(function ($query) use ($pendingChangeIds): void {
                $query->whereNull('data->role_assignment_change_id')
                    ->orWhereNotIn('data->role_assignment_change_id', $pendingChangeIds);
            });
        }

        return $query;
    }

}
