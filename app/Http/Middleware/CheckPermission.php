<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->status === 'inactive') {
            return response()->json(['message' => 'Your account is inactive.'], 403);
        }

        $user->loadMissing('role.permissions');

        if (strtolower((string) $user->role?->name) === 'admin') {
            return $next($request);
        }

        if (empty($permissions)) {
            return $next($request);
        }

        $userPermissions = $user->role?->permissions->pluck('name')->all() ?? [];

        foreach ($permissions as $permission) {
            if (in_array($permission, $userPermissions, true)) {
                return $next($request);
            }
        }

        return response()->json([
            'message' => 'Forbidden. You do not have permission to perform this action.',
        ], 403);
    }
}
