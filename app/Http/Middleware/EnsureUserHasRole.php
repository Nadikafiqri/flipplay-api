<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi berbasis role (RBAC).
 *
 * Dipakai sebagai: Route::middleware('role:creator')
 * Wajib berjalan setelah auth:api agar $request->user() sudah terisi.
 */
class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== $role) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses ke resource ini.');
        }

        return $next($request);
    }
}
