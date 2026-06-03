<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        $hasRole = match ($role) {
            'client' => $user->isClient(),
            'artisan' => $user->isArtisan(),
            'admin' => $user->isAdmin(),
            default => false,
        };

        if (!$hasRole) {
            return response()->json(['message' => 'Accès refusé. Rôle ' . $role . ' requis.'], 403);
        }

        return $next($request);
    }
}
