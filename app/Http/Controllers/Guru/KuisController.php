<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Quiz;
use App\Models\Subject;
use App\Services\QuestionCsvParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Illuminate\Support\Facades\Storage;

class KuisController extends Controller
{
    public function index(Request $request)
    {
        $kuis = Quiz::where('creator_id', $request->user()->id)
            ->withCount('questions')
            ->latest()
            ->paginate(10);

        return view('guru.kuis.index', compact('kuis'));
    }

    public static function daftarMapel(): array
    {
        return Subject::orderBy('name')->pluck('name')->all();
    }

    public function create(Request $request)
    {
        $terpilih = array_filter([$request->integer('kelas_id') ?: null]);

        return view('guru.kuis.create', [
            'mapel'        => self::daftarMapel(),
            'daftarKelas'  => $this->daftarKelas(),
            'kelasDipilih' => $terpilih,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'subject'     => ['required', Rule::in(self::daftarMapel())],
            'description' => ['nullable', 'string'],
            'image' =>['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'kelas_ids'   => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'distinct', 'exists:kelas,id'],
        ], [
            'title.required'     => 'Judul kuis wajib diisi.',
            'subject.required'   => 'Pilih mata pelajaran.',
            'subject.in'         => 'Mata pelajaran tidak tersedia.',
            'kelas_ids.required' => 'Pilih minimal satu kelas yang akan mengerjakan kuis ini.',
            'kelas_ids.min'      => 'Pilih minimal satu kelas yang akan mengerjakan kuis ini.',
            'kelas_ids.*.exists' => 'Kelas yang dipilih tidak ditemukan.',
        ]);

        $kelasIds = $data['kelas_ids'];
        unset($data['kelas_ids']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('kuis', 'public');
        }
        unset($data['image'], $data['hapus_gambar']);

        $quiz = DB::transaction(function () use ($data, $kelasIds, $request) {
            $quiz = new Quiz($data);
            $quiz->creator_id = $request->user()->id;
            $quiz->save();
            $quiz->kelas()->sync($kelasIds);

            return $quiz;
        });

        return redirect()->route('guru.kuis.show', $quiz)
            ->with('success', 'Kuis dibuat. Sekarang tambahkan soalnya: ketik satu per satu atau impor dari file CSV.');
    }

    public function edit(Request $request, Quiz $quiz)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $mapel = collect(self::daftarMapel())->push($quiz->subject)->filter()->unique()->values()->all();

        return view('guru.kuis.edit', [
            'quiz'         => $quiz,
            'mapel'        => $mapel,
            'daftarKelas'  => $this->daftarKelas(),
            'kelasDipilih' => $quiz->kelas()->pluck('kelas.id')->all(),
        ]);
    }

    public function update(Request $request, Quiz $quiz)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'subject'     => ['required', Rule::in([...self::daftarMapel(), $quiz->subject])],
            'description' => ['nullable', 'string'],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar'=> ['nullable', 'boolean'],
            'kelas_ids'   => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'distinct', 'exists:kelas,id'],
        ], [
            'title.required'     => 'Judul kuis wajib diisi.',
            'subject.required'   => 'Pilih mata pelajaran.',
            'subject.in'         => 'Mata pelajaran tidak tersedia.',
            'kelas_ids.required' => 'Pilih minimal satu kelas yang akan mengerjakan kuis ini.',
            'kelas_ids.min'      => 'Pilih minimal satu kelas yang akan mengerjakan kuis ini.',
            'kelas_ids.*.exists' => 'Kelas yang dipilih tidak ditemukan.',
        ]);

        $kelasIds = $data['kelas_ids'];
        unset($data['kelas_ids']);
        $hapusGambar = $request->boolean('hapus_gambar');
        if ($request->hasFile('image')) {
            if ($quiz->image_path) {
                Storage::disk('public')->delete($quiz->image_path);
            }
            $data['image_path'] = $request->file('image')->store('kuis', 'public');
        } elseif ($hapusGambar && $quiz->image_path) {
            Storage::disk('public')->delete($quiz->image_path);
            $data['image_path'] = null;
        }
        unset($data['image'], $data['hapus_gambar']);

        DB::transaction(function () use ($quiz, $data, $kelasIds) {
            $quiz->update($data);
            $quiz->kelas()->sync($kelasIds);
        });

        return redirect()->route('guru.kuis.show', $quiz)->with('success', 'Data kuis diperbarui.');
    }

    public function destroy(Request $request, Quiz $quiz)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $peserta = $quiz->attempts()->distinct('user_id')->count('user_id');
        if ($peserta > 0) {
            return back()->with('error', "Kuis \"{$quiz->title}\" sudah dikerjakan {$peserta} siswa, jadi tidak bisa dihapus agar nilainya tidak hilang.");
        }

        $judul = $quiz->title;
        $quiz->delete();

        return redirect()->route('guru.kuis.index')->with('success', "Kuis \"{$judul}\" dihapus.");
    }

    private function daftarKelas()
    {
        return Kelas::query()
            ->with(['tingkat:id,romawi,angka', 'jurusan:id,kode,nama'])
            ->get(['id', 'nama', 'nomor', 'jurusan_id', 'tingkat_id']);
    }

    public function import(Request $request, Quiz $quiz)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $quiz->load(['questions' => fn ($q) => $q->orderBy('sort_order')->with('options')]);

        return view('guru.kuis.import', compact('quiz'));
    }

    public function importStore(Request $request, Quiz $quiz, QuestionCsvParser $parser)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.mimes'    => 'File harus berformat .csv.',
            'file.max'      => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            $hasil = $parser->parseFile($request->file('file')->getRealPath());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($hasil['errors'] !== []) {
            return back()
                ->with('error', 'Ada baris yang tidak valid. Tidak ada soal yang disimpan.')
                ->with('csv_errors', $hasil['errors']);
        }

        if ($hasil['questions'] === []) {
            return back()->with('error', 'Tidak ada soal di file CSV.');
        }

        DB::transaction(function () use ($quiz, $hasil) {
            $urutan = $quiz->questions()->count();

            foreach ($hasil['questions'] as $item) {
                $soal = $quiz->questions()->create([
                'prompt'      => $item['prompt'],
                'explanation' => $item['explanation'] ?? null,
                'points'      => $item['points'] ?? 1,
                'sort_order'  => $urutan++,
            ]);

                foreach ($item['options'] as $i => $opsi) {
                    $soal->options()->create([
                        'option_text' => $opsi['text'],
                        'is_correct'  => $opsi['is_correct'],
                        'sort_order'  => $i,
                    ]);
                }
            }
        });

        return redirect()->route('guru.kuis.import', $quiz)
            ->with('success', count($hasil['questions']).' soal berhasil diimpor.');
    }

    public function editSoal(Request $request, Quiz $quiz, int $soal)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $soal = $quiz->questions()->with(['options' => fn ($q) => $q->orderBy('sort_order')])
            ->whereKey($soal)->firstOrFail();

        return view('guru.kuis.edit-soal', compact('quiz', 'soal'));
    }

    public function updateSoal(Request $request, Quiz $quiz, int $soal)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $soal = $quiz->questions()->whereKey($soal)->firstOrFail();

        $data = $request->validate([
            'prompt'    => ['required', 'string'],
            'options'   => ['required', 'array', 'size:4'],
            'options.*' => ['nullable', 'string', 'max:255'],
            'correct'   => ['required', 'integer', 'between:0,3'],
            'explanation' => ['nullable', 'string', 'max:2000'],
        ], [
            'prompt.required'  => 'Teks soal wajib diisi.',
            'options.*.max'    => 'Pilihan jawaban maksimal 255 karakter.',
            'correct.required' => 'Pilih jawaban yang benar.',
            'explanation.max' => 'Alasan maksimal 2000 karakter.',
        ]);

        $opsi = collect($data['options'])
            ->map(fn ($teks, $i) => ['index' => $i, 'text' => trim((string) $teks)])
            ->filter(fn ($o) => $o['text'] !== '')
            ->values();

        if ($opsi->count() < 2) {
            return back()->withInput()->withErrors(['options' => 'Minimal dua pilihan jawaban harus diisi.']);
        }

        if (! $opsi->contains('index', (int) $data['correct'])) {
            return back()->withInput()->withErrors(['correct' => 'Jawaban benar harus dipilih dari pilihan yang terisi.']);
        }

        $opsiLama = $soal->options()->orderBy('sort_order')->orderBy('id')->get()
    ->map(fn ($o) => [(string) $o->option_text, (bool) $o->is_correct])
    ->all();

$opsiBaru = $opsi
    ->map(fn ($o) => [$o['text'], $o['index'] === (int) $data['correct']])
    ->all();

$opsiBerubah = $opsiLama !== $opsiBaru;

DB::transaction(function () use ($soal, $data, $opsi, $opsiBerubah, $request) {
    $perubahan = ['prompt' => trim($data['prompt'])];

    if ($request->has('explanation')) {
        $perubahan['explanation'] = filled($data['explanation'] ?? null)
            ? trim($data['explanation'])
            : null;
    }

    $soal->update($perubahan);

    if (! $opsiBerubah) {
        return;
    }

    $soal->options()->delete();
    foreach ($opsi as $urutan => $o) {
        $soal->options()->create([
            'option_text' => $o['text'],
            'is_correct'  => $o['index'] === (int) $data['correct'],
            'sort_order'  => $urutan,
        ]);
    }
});
       
        return redirect()->route('guru.kuis.import', $quiz)->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroySoal(Request $request, Quiz $quiz, int $soal)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $quiz->questions()->whereKey($soal)->firstOrFail()->delete();

        return back()->with('success', 'Soal dihapus.');
    }

    public function template()
    {
        $baris = [
            ['Soal', 'Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Jawaban Benar', 'Poin', 'Pembahasan'],
            ['Contoh 1: Berapa hasil 2 + 2?', '3', '4', '5', '6', 'B', '1', 'Dua ditambah dua sama dengan empat.'],
            ['Contoh 2: Ibu kota Indonesia adalah...', 'Bandung', 'Surabaya', 'Jakarta', 'Medan', 'C', '2', 'Jakarta adalah ibu kota negara Indonesia.'],
            ['Contoh 3: Planet terdekat dari Matahari adalah...', 'Merkurius', 'Venus', 'Bumi', 'Mars', 'A', '', ''],
        ];

        $isi = "\xEF\xBB\xBF";
        foreach ($baris as $kolom) {
            $isi .= implode(';', array_map(fn ($k) => '"'.str_replace('"', '""', $k).'"', $kolom))."\r\n";
        }

        return response($isi, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-soal.csv"',
        ]);
    }

    private function pastikanMilikGuru(Request $request, Quiz $quiz): void
    {
        abort_unless($quiz->creator_id === $request->user()->id, 403, 'Kuis ini bukan milik Anda.');
    }
}
