<?php

namespace App\Http\Middleware;

use App\Support\AdminDashboardAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ShareActiveRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            $user->loadMissing('media');
            $roles = $request->attributes->get('availableRoles') ?? AdminDashboardAccess::assignedRoles($user);
            $activeRole = $request->attributes->get('activeRole') ?? $roles->first();
            $roleSlugs = $request->attributes->get('roleSlugs')
                ?? AdminDashboardAccess::slugsForRoles($roles);

            if ($activeRole) {
                URL::defaults(['roleSlug' => $roleSlugs[$activeRole->id]]);
            }

            view()->share('activeRole', $activeRole);
            view()->share('availableRoles', $roles);
            view()->share('roleSlugs', $roleSlugs);
        }

        return $next($request);
    }
}
