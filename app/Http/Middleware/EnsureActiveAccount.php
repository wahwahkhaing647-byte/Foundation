<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $isActive = $user->getAttribute('is_active');
        if ($isActive === null) {
            $isActive = $user->newQuery()->whereKey($user->getKey())->value('is_active');
        }

        if ((bool) $isActive) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return response()->json(['message' => trans('auth.failed')], 401);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->guest(route('login'));
    }
}
