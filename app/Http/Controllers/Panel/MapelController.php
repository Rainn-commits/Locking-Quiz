<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Quiz;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MapelController extends Controller
{
    private const PESAN = [
        'name.required' => 'Nama mata pelajaran wajib diisi.',
        'name.unique'   => 'Mata pelajaran ini sudah ada.',
        'name.max'      => 'Nama mata pelajaran maksimal 100 karakter.',
        'image.image'   => 'File harus berupa gambar.',
        'image.mimes'   => 'Gambar harus berformat jpg, jpeg, png, atau webp.',
        'image.max'     => 'Ukuran gambar maksimal 2 MB.',
    ];

    public function index()
    {
        $jumlahKuis = Quiz::query()
            ->selectRaw('lower(subject) as nama, count(*) as jumlah')
            ->groupByRaw('lower(subject)')
            ->pluck('jumlah', 'nama');

        $mapel = Subject::orderBy('name')->get()
            ->each(fn (Subject $s) => $s->jumlah_kuis = (int) ($jumlahKuis[mb_strtolower($s->name)] ?? 0));

        return view('admin.mapel.index', compact('mapel'));
    }

    public function create()
    {
        return view('admin.mapel.form', ['mapel' => new Subject()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $mapel = Subject::create([
            'name'       => $data['name'],
            'image_path' => $request->hasFile('image') ? $request->file('image')->store('subjects', 'public') : null,
        ]);

        AuditLog::record($request->user(), 'create_mapel', 'subjects', $mapel->id, $request->ip());

        return redirect()->route('admin.mapel.index')->with('success', "Mata pelajaran {$mapel->name} berhasil ditambahkan.");
    }

    public function edit(Subject $mapel)
    {
        return view('admin.mapel.form', compact('mapel'));
    }

    public function update(Request $request, Subject $mapel)
    {
        $data = $this->validasi($request, $mapel);
        $namaLama = $mapel->name;

        DB::transaction(function () use ($request, $mapel, $data, $namaLama) {
            $mapel->name = $data['name'];

            if ($request->hasFile('image')) {
                $this->hapusGambar($mapel);
                $mapel->image_path = $request->file('image')->store('subjects', 'public');
            } elseif ($request->boolean('remove_image')) {
                $this->hapusGambar($mapel);
                $mapel->image_path = null;
            }

            $mapel->save();

            if ($namaLama !== $mapel->name) {
                Quiz::whereRaw('lower(subject) = lower(?)', [$namaLama])->update(['subject' => $mapel->name]);
            }
        });

        AuditLog::record($request->user(), 'update_mapel', 'subjects', $mapel->id, $request->ip());

        return redirect()->route('admin.mapel.index')->with('success', "Mata pelajaran {$mapel->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Subject $mapel)
    {
        $dipakai = $mapel->quizCount();

        if ($dipakai > 0) {
            return back()->with('error', "Mata pelajaran {$mapel->name} masih dipakai {$dipakai} kuis, jadi tidak bisa dihapus.");
        }

        $id = $mapel->id;
        $nama = $mapel->name;
        $mapel->delete(); 

        AuditLog::record($request->user(), 'delete_mapel', 'subjects', $id, $request->ip());

        return redirect()->route('admin.mapel.index')->with('success', "Mata pelajaran {$nama} dihapus.");
    }

    private function validasi(Request $request, ?Subject $mapel = null): array
    {
        $request->merge(['name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name')))]);

        return $request->validate([
            'name'         => ['required', 'string', 'max:100',
                               Rule::unique('subjects', 'name')->ignore($mapel?->id)],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ], self::PESAN);
    }

    private function hapusGambar(Subject $mapel): void
    {
        if ($mapel->image_path) {
            Storage::disk('public')->delete($mapel->image_path);
        }
    }
}
