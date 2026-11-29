<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Flatten in case comma-delimited string was passed: e.g. "admin,ketua"
        $flatRoles = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $r) {
                $trimmed = trim($r);
                if ($trimmed !== '') {
                    $flatRoles[] = $trimmed;
                }
            }
        }

        // Stealth Hardening: If route is strictly for 'admin', hide its existence with 404 from guests & non-admins
        if ($flatRoles === ['admin'] && (! $user || ! $user->hasRole('admin'))) {
            abort(404);
        }

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->hasRole($flatRoles)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
