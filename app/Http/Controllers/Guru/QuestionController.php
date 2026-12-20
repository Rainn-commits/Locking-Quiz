<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    public const MAX_OPTIONS = 4; 

    private const PESAN = [
        'prompt.required'          => 'Teks soal wajib diisi.',
        'image.image'              => 'File harus berupa gambar.',
        'image.mimes'              => 'Gambar harus berformat jpg, jpeg, png, atau webp.',
        'image.max'                => 'Ukuran gambar maksimal 2 MB.',
        'options.required'         => 'Pilihan jawaban wajib diisi.',
        'options.*.text.max'       => 'Teks pilihan jawaban maksimal 255 karakter.',
        'options.*.image.image'    => 'Gambar pilihan jawaban harus berupa gambar.',
        'options.*.image.mimes'    => 'Gambar pilihan jawaban harus berformat jpg, jpeg, png, atau webp.',
        'options.*.image.max'      => 'Ukuran gambar pilihan jawaban maksimal 2 MB.',
        'correct.required'         => 'Pilih satu jawaban yang benar.',
        'points.integer'           => 'Poin soal harus berupa angka bulat.',
        'points.between'           => 'Poin soal harus antara 1 dan 100.',
        'explanation.max'          => 'Alasan maksimal 2000 karakter.',
        'explanation.max'          => 'Alasan maksimal 2000 karakter.',
    ];

    public function create(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        return view('guru.soal.form', [
            'kuis'    => $quiz,
            'soal'    => new Question(),
            'opsi'    => $this->formOptions(null),
            'correct' => old('correct'),
            'max'     => self::MAX_OPTIONS,
        ] + $this->navigasi($quiz, null));
    }

    public function store(Request $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        [$data, $options] = $this->validated($request, null);

        DB::transaction(function () use ($request, $quiz, $data, $options) {
            $soal = $quiz->questions()->create([
                'prompt'      => $data['prompt'],
                'explanation' => $this->alasan($data),
                'points'      => (int) ($data['points'] ?? 1),
                'image_path' => $request->hasFile('image')
                    ? $request->file('image')->store('questions', 'public')
                    : null,
                'sort_order' => $quiz->questions()->exists() ? ((int) $quiz->questions()->max('sort_order')) + 1 : 0,
            ]);

            $this->syncOptions($soal, $options, $request);

            AuditLog::record($request->user(), 'create_soal', 'questions', $soal->id, $request->ip());
        });

        $nomor = $quiz->questions()->count();

        if ($ke = $this->tujuanLanjut($request, $quiz)) {
            return redirect()->to($ke)->with('success', "Soal nomor {$nomor} disimpan.");
        }

        return redirect()->route('guru.soal.create', $quiz)
            ->with('success', "Soal nomor {$nomor} disimpan. Lanjut isi soal nomor " . ($nomor + 1) . '.');
    }

    public function edit(Quiz $quiz, Question $question)
    {
        Gate::authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);

        $question->load(['options' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);

        $correct = $question->options->search(fn ($o) => $o->is_correct);

        return view('guru.soal.form', [
            'kuis'    => $quiz,
            'soal'    => $question,
            'opsi'    => $this->formOptions($question),
            'correct' => old('correct', $correct === false ? null : $correct),
            'max'     => self::MAX_OPTIONS,
        ] + $this->navigasi($quiz, $question));
    }

    public function update(Request $request, Quiz $quiz, Question $question)
    {
        Gate::authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);

        [$data, $options] = $this->validated($request, $question);

        DB::transaction(function () use ($request, $question, $data, $options) {
            $question->prompt = $data['prompt'];
            $question->points = (int) ($data['points'] ?? $question->points ?? 1);
            if ($request->has('explanation')) {
                $question->explanation = $this->alasan($data);
            }
            if ($request->hasFile('image')) {
                $this->deleteImage($question);
                $question->image_path = $request->file('image')->store('questions', 'public');
            } elseif ($request->boolean('remove_image')) {
                $this->deleteImage($question);
                $question->image_path = null;
            } 

            $question->save();

            $this->syncOptions($question, $options, $request);

            AuditLog::record($request->user(), 'update_soal', 'questions', $question->id, $request->ip());
        });

        if ($ke = $this->tujuanLanjut($request, $quiz)) {
            return redirect()->to($ke)->with('success', 'Soal sebelumnya berhasil disimpan.');
        }

        return redirect()->route('guru.soal.edit', [$quiz, $question])->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(Request $request, Quiz $quiz, Question $question)
    {
        Gate::authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);

        $id = $question->id;
        $question->delete(); 

        AuditLog::record($request->user(), 'delete_soal', 'questions', $id, $request->ip());

        $tujuan = $request->input('kembali') === 'editor'
            ? route('guru.soal.create', $quiz)
            : route('guru.kuis.show', $quiz);

        return redirect()->to($tujuan)->with('success', 'Soal berhasil dihapus.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array{index: int, id: ?int, text: ?string, is_correct: bool, remove_image: bool}>}
     */
    private function validated(Request $request, ?Question $question): array
    {
        $data = $request->validate([
            'prompt'                 => ['required', 'string', 'max:5000'],
            'image'                  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image'           => ['nullable', 'boolean'],
            'options'                => ['required', 'array', 'max:' . self::MAX_OPTIONS],
            'options.*.id'           => ['nullable', 'integer'],
            'options.*.text'         => ['nullable', 'string', 'max:255'],
            'options.*.image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'options.*.remove_image' => ['nullable', 'boolean'],
            'correct'                => ['required', 'integer', 'between:0,' . (self::MAX_OPTIONS - 1)],
            'points'                 => ['nullable', 'integer', 'between:1,100'],
            'points'                 => ['nullable', 'integer', 'between:1,100'],
            'explanation'            => ['nullable', 'string', 'max:2000'],
        ], self::PESAN);

        $existing = $question ? $question->options()->get()->keyBy('id') : collect();

        $filled = [];
        foreach ($data['options'] as $index => $option) {
            $index    = (int) $index;
            $text     = trim((string) ($option['text'] ?? ''));
            $hasNew   = $request->hasFile("options.$index.image");
            $old      = isset($option['id']) ? $existing->get((int) $option['id']) : null; // id asing diabaikan
            $remove   = filter_var($option['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $keepsOld = $old?->image_path !== null && ! $remove;

            if ($text === '' && ! $hasNew && ! $keepsOld) {
                continue;
            }

            $filled[$index] = [
                'index'        => $index,
                'id'           => $old?->id,
                'text'         => $text !== '' ? $text : null,
                'is_correct'   => $index === (int) $data['correct'],
                'remove_image' => $remove,
            ];
        }

        if (count($filled) < 2) {
            throw ValidationException::withMessages(['options' => 'Minimal dua pilihan jawaban harus diisi (teks atau gambar).']);
        }

        if (! array_key_exists((int) $data['correct'], $filled)) {
            throw ValidationException::withMessages(['correct' => 'Jawaban yang benar harus berupa pilihan yang terisi.']);
        }

        return [$data, array_values($filled)];
    }

    /**
     * @param  array<int, array{index: int, id: ?int, text: ?string, is_correct: bool, remove_image: bool}>  $options
     */
    private function syncOptions(Question $question, array $options, Request $request): void
    {
        $existing = $question->options()->get()->keyBy('id');
        $kept = [];

        foreach ($options as $position => $item) {
            $file   = $request->file("options.{$item['index']}.image");
            $option = $item['id'] !== null ? $existing->get($item['id']) : null;

            $attributes = [
                'option_text' => $item['text'],
                'is_correct'  => $item['is_correct'],
                'sort_order'  => $position,
            ];

            if ($option === null) {
                $question->options()->create($attributes + [
                    'image_path' => $file?->store('question-options', 'public'),
                ]);

                continue;
            }

            if ($file !== null) {
                $option->deleteImageFile();
                $attributes['image_path'] = $file->store('question-options', 'public');
            } elseif ($item['remove_image']) {
                $option->deleteImageFile();
                $attributes['image_path'] = null;
            }

            $option->update($attributes);
            $kept[] = $option->id;
        }

        $existing->except($kept)->each->delete();
    }

    private function deleteImage(Question $question): void
    {
        if ($question->image_path) {
            Storage::disk('public')->delete($question->image_path);
        }
    }

    private function alasan(array $data): ?string
    {
        $alasan = trim((string) ($data['explanation'] ?? ''));

        return $alasan !== '' ? $alasan : null;
    }

    /**
     * @return array<int, array{id: ?int, text: ?string, image_url: ?string, remove_image: bool}>
     */

    private function tujuanLanjut(Request $request, Quiz $quiz): ?string
    {
        $ke = (string) $request->input('lanjut_ke', '');
        if ($ke === '') {
            return null;
        }

        $path = '/' . ltrim((string) parse_url($ke, PHP_URL_PATH), '/');
        $kuis = '/' . ltrim((string) parse_url(route('guru.kuis.show', $quiz), PHP_URL_PATH), '/');

        $boleh = $path === $kuis
            || preg_match('#^' . preg_quote($kuis, '#') . '/soal/(create|\d+/edit)$#', $path) === 1;

        return $boleh ? url($path) : null;
    }

    private function navigasi(Quiz $quiz, ?Question $aktif): array
    {
        $daftar = $quiz->questions()->orderBy('sort_order')->orderBy('id')->get(['id', 'points']);
        $nomor = $aktif ? $daftar->search(fn ($q) => $q->id === $aktif->id) + 1 : $daftar->count() + 1;

        return ['daftarSoal' => $daftar, 'nomor' => $nomor];
    }

    private function formOptions(?Question $question): array
    {
        $existing = $question
            ? $question->options()->orderBy('sort_order')->orderBy('id')->get()
            : collect();
        $byId   = $existing->keyBy('id');
        $result = [];

        for ($i = 0; $i < self::MAX_OPTIONS; $i++) {
            $id     = old("options.$i.id", $existing->values()->get($i)?->id);
            $option = $id ? $byId->get((int) $id) : null;

            $result[$i] = [
                'id'           => $option?->id,
                'text'         => old("options.$i.text", $option?->option_text ?? ''),
                'image_url'    => $option?->image_url,
                'remove_image' => (bool) old("options.$i.remove_image"),
            ];
        }

        return $result;
    }
}
