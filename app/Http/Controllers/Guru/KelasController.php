<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\KelasRequest;
use App\Models\AuditLog;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\TingkatKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function create()
    {
        return view('guru.kelas.create', [
            'daftarJurusan' => Jurusan::orderBy('nama')->get(),
            'daftarTingkat' => TingkatKelas::orderBy('id')->get(),
            'kelas' => new Kelas(),
        ]);
    }

    public function store(KelasRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('kelas', 'public');
        }
        unset($data['image'], $data['hapus_gambar']);

        $kelas = Kelas::simpan($data);

        AuditLog::record($request->user(), 'create_kelas', 'kelas', $kelas->id, $request->ip());

        return redirect()->route('guru.dashboard')->with('success', "Kelas \"{$kelas->nama}\" ditambahkan.");
    }

    public function edit(Kelas $kelas)
    {
        return view('guru.kelas.edit', [
            'kelas' => $kelas,
            'jumlahSiswa' => $kelas->jumlahSiswa(),
            'daftarJurusan' => Jurusan::orderBy('nama')->get(),
            'daftarTingkat' => TingkatKelas::orderBy('id')->get(),
        ]);
    }

    public function update(KelasRequest $request, Kelas $kelas)
    {
        $data = $request->validated();

        if ($alasan = $kelas->alasanTidakBisaPindah((int) $data['jurusan_id'], (int) $data['tingkat_id'])) {
            return back()->withInput()->with('error', $alasan);
        }

        $hapusGambar = $request->boolean('hapus_gambar');
        if ($request->hasFile('image')) {
            if ($kelas->image_path) {
                Storage::disk('public')->delete($kelas->image_path);
            }
            $data['image_path'] = $request->file('image')->store('kelas', 'public');
        } elseif ($hapusGambar && $kelas->image_path) {
            Storage::disk('public')->delete($kelas->image_path);
            $data['image_path'] = null;
        }
        unset($data['image'], $data['hapus_gambar']);

        Kelas::simpan($data, $kelas);

        AuditLog::record($request->user(), 'update_kelas', 'kelas', $kelas->id, $request->ip());

        return redirect()->route('guru.dashboard')->with('success', "Kelas \"{$kelas->nama}\" diperbarui.");
    }

    public function destroy(Request $request, Kelas $kelas)
    {
        if ($alasan = $kelas->alasanTidakBisaDihapus()) {
            return redirect()->route('guru.dashboard')->with('error', $alasan);
        }

        $id = $kelas->id;
        $nama = $kelas->nama;
        $gambar = $kelas->image_path;
        $kelas->delete();

        if ($gambar) {
            Storage::disk('public')->delete($gambar);
        }

        AuditLog::record($request->user(), 'delete_kelas', 'kelas', $id, $request->ip());

        return redirect()->route('guru.dashboard')->with('success', "Kelas \"{$nama}\" dihapus.");
    }
}
