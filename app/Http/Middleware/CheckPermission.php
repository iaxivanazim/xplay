<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = Auth::user();

        if (!$user || !method_exists($user, 'hasAnyPermission') || !$user->isActive()) {
            abort(403, 'Unauthorized');
        }

        $required = array_filter(array_map('trim', explode('|', $permission)));
        if (!$user->hasAnyPermission($required)) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}
