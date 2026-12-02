<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga halaman panel guru (web/session).
 * Hanya akun role "guru" berstatus "active" yang boleh masuk.
 */
class EnsureGuruWeb
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user) {
            return redirect()->route('guru.login');
        }

        if ($user->role !== 'guru') {
            // Sesi milik role lain (mis. admin) tidak dihapus, cukup ditolak.
            return redirect()->route('guru.login')
                ->withErrors(['email' => 'Halaman ini khusus akun guru.']);
        }

        if ($user->status !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('guru.login')
                ->withErrors(['email' => 'Akun belum diverifikasi atau tidak aktif.']);
        }

        return $next($request);
    }
}
