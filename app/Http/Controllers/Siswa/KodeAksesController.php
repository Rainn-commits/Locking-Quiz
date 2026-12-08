<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use Illuminate\Http\Request;

class KodeAksesController extends Controller
{
    public function cari(Request $request)
    {
        $data = $request->validate([
            'kode_akses' => 'required|string|max:10',
        ], [
            'kode_akses.required' => 'Kode akses wajib diisi.',
        ]);

        $quiz = Quiz::query()
            ->untukSiswa($request->user())
            ->where('status', 'published')
            ->where('access_code', mb_strtoupper(trim($data['kode_akses'])))
            ->withCount('questions')
            ->first();

        if (! $quiz) {
            return response()->json(['message' => 'Kode akses tidak ditemukan.'], 404);
        }

        return response()->json(['quiz' => $quiz]);
    }
}
