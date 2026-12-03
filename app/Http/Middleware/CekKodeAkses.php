<?php

namespace App\Http\Middleware;

use App\Models\Quiz;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekKodeAkses
{
    public function handle(Request $request, Closure $next): Response
    {
        $quiz = $request->route('quiz');
        if ($quiz !== null && ! $quiz instanceof Quiz) {
            $quiz = Quiz::find($quiz);
        }

        if ($quiz && filled($quiz->access_code)) {
            $kode = mb_strtoupper(trim((string) $request->input('kode_akses', '')));

            if ($kode === '') {
                return response()->json(['message' => 'Kuis ini membutuhkan kode akses.'], 422);
            }
            if ($kode !== $quiz->access_code) {
                return response()->json(['message' => 'Kode akses salah.'], 422);
            }
        }

        return $next($request);
    }
}
