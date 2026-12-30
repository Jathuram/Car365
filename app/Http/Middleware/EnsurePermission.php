<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (!$user || !$user->is_active) {
            abort(403, 'Your account is inactive or unauthorized.');
        }

        if ($user->hasPermission($permission)) {
            return $next($request);
        }

        abort(403, "Missing required permission: {$permission}");
    }
}
