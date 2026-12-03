<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TolakSiswaTerkunci
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_banned) {
            return response()->json([
                'message'  => 'Akun kamu terkunci karena melanggar aturan ujian. Minta unlock token ke guru/pengawas, lalu masukkan lewat menu Buka Kunci.',
                'terkunci' => true,
            ], 423);
        }

        return $next($request);
    }
}