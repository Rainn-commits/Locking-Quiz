<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\TingkatKelas;
use Illuminate\Http\Request;

/**
 * Halaman kelas guru: tampil setelah login, sebelum daftar kuis.
 */
class KelasController extends Controller
{
    public function index(Request $request)
    {
        $filter = [
            'q'          => trim((string) $request->query('q')),
            'jurusan_id' => $request->integer('jurusan_id') ?: null,
            'tingkat_id' => $request->integer('tingkat_id') ?: null,
        ];

        $kelas = Kelas::withJumlahSiswa()
            ->with(['jurusan:id,nama', 'tingkat:id,romawi'])
            ->when($filter['q'] !== '', fn ($q) => $q->whereRaw('LOWER(nama) LIKE ?', ['%' . mb_strtolower($filter['q']) . '%']))
            ->when($filter['jurusan_id'], fn ($q, $id) => $q->where('jurusan_id', $id))
            ->when($filter['tingkat_id'], fn ($q, $id) => $q->where('tingkat_id', $id))
            ->orderBy('tingkat_id')->orderBy('jurusan_id')->orderBy('nomor')
            ->paginate(12)
            ->withQueryString();

        return view('guru.kelas.index', [
            'kelas'         => $kelas,
            'filter'        => $filter,
            'daftarJurusan' => Jurusan::orderBy('nama')->get(['id', 'nama']),
            'daftarTingkat' => TingkatKelas::orderBy('angka')->get(['id', 'romawi']),
        ]);
    }
}
