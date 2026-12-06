<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna memiliki sesi login & JWT token dari Express API.
 */
class EnsureApiAuthenticated
{
    /**
     * Menolak akses dan mengarahkan ke halaman login jika sesi belum ada.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('api_token') || !session()->has('api_user')) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        return $next($request);
    }
}
