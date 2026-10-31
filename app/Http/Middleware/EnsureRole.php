<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Role-based access control for protected routes (NFR05). */
class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): \Symfony\Component\HttpFoundation\Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()
                ->route('login')
                ->with('status', 'Please sign in to continue.');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'This area is restricted to '.implode(' or ', $roles).' accounts.');
        }

        return $next($request);
    }
}
