<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanAdministrator314
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'Akses ditolak.');
        }

        // Periksa apakah pengguna memiliki peran administrator berdasarkan nama peran (tanpa hardcode role_id)
        $isAdmin = (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['administrator', 'admin']))
            || (isset($user->role) && in_array(strtolower((string) $user->role->name), ['administrator', 'admin'], true));

        if (!$isAdmin) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk administrator.');
        }

        return $next($request);
    }
}
