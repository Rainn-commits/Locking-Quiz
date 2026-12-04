<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Subject;
use App\Services\QuestionCsvParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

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

    public function create()
    {
        $mapel = Schema::hasTable('subjects')
            ? Subject::orderBy('name')->pluck('name')
            : collect();

        return view('guru.kuis.create', compact('mapel'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'subject'     => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
        ], [
            'title.required'   => 'Judul kuis wajib diisi.',
            'subject.required' => 'Mata pelajaran wajib diisi.',
        ]);

        $data['subject'] = Subject::canonicalName($data['subject']);

        $quiz = new Quiz($data);
        $quiz->creator_id = $request->user()->id;
        $quiz->save();

        return redirect()->route('guru.kuis.import', $quiz)
            ->with('success', 'Kuis dibuat. Sekarang impor soalnya dari file CSV.');
    }

    public function edit(Request $request, Quiz $quiz)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $mapel = Schema::hasTable('subjects')
            ? Subject::orderBy('name')->pluck('name')
            : collect();

        return view('guru.kuis.edit', compact('quiz', 'mapel'));
    }

    public function update(Request $request, Quiz $quiz)
    {
        $this->pastikanMilikGuru($request, $quiz);

        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'subject'     => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
        ], [
            'title.required'   => 'Judul kuis wajib diisi.',
            'subject.required' => 'Mata pelajaran wajib diisi.',
        ]);

        $data['subject'] = Subject::canonicalName($data['subject']);
        $quiz->update($data);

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
                    'prompt'     => $item['prompt'],
                    'sort_order' => $urutan++,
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
            'options'   => ['required', 'array', 'size:5'],
            'options.*' => ['nullable', 'string', 'max:255'],
            'correct'   => ['required', 'integer', 'between:0,4'],
        ], [
            'prompt.required'  => 'Teks soal wajib diisi.',
            'options.*.max'    => 'Pilihan jawaban maksimal 255 karakter.',
            'correct.required' => 'Pilih jawaban yang benar.',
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

        DB::transaction(function () use ($soal, $data, $opsi) {
            $soal->update(['prompt' => trim($data['prompt'])]);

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
        $isi = "soal,a,b,c,d,e,jawaban\n"
            ."\"Berapa hasil 2 + 2?\",3,4,5,6,,B\n"
            ."Ibu kota Indonesia adalah...,Bandung,Jakarta,Surabaya,Medan,,B\n";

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
