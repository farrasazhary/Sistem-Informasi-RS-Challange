<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses route berdasarkan role pengguna (dokter, farmasi, pasien).
 */
class EnsureApiRole
{
    /**
     * Mengembalikan HTTP 403 jika role pengguna tidak termasuk dalam daftar yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = session('api_user');
        if (!$user || !in_array($user['role'] ?? null, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
