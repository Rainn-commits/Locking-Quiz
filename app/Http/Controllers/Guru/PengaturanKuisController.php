<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengaturanKuisController extends Controller
{
    private const HURUF_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function edit(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        $quiz->loadCount('questions')->load('kelas');

        return view('guru.kuis.pengaturan', ['kuis' => $quiz]);
    }

    public function update(Request $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        if ($request->filled('kode_akses')) {
            $request->merge(['kode_akses' => mb_strtoupper(trim((string) $request->kode_akses))]);
        }

        $data = $request->validate([
            'start_at'          => ['nullable', 'date'],
            'end_at'            => ['nullable', 'date', Rule::when($request->filled('start_at'), 'after:start_at')],
            'duration_minutes'  => ['nullable', 'integer', 'between:1,600'],
            'passing_score'     => ['required', 'integer', 'between:0,100'],
            'max_violations'    => ['required', 'integer', 'between:1,20'],
            'mode_kode'         => ['required', Rule::in(['tanpa', 'manual', 'otomatis'])],
            'kode_akses'        => ['nullable', 'required_if:mode_kode,manual', 'string', 'regex:/^[A-Z0-9]{4,10}$/',
                                    Rule::unique('quizzes', 'access_code')->ignore($quiz->id)],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options'   => ['sometimes', 'boolean'],
            'jadwal_kelas'            => ['sometimes', 'array'],
            'jadwal_kelas.*.start_at' => ['nullable', 'date'],
            'jadwal_kelas.*.end_at'   => ['nullable', 'date'],
        ], [
            'end_at.after'             => 'Waktu selesai harus setelah waktu mulai.',
            'duration_minutes.between' => 'Durasi harus antara 1 dan 600 menit.',
            'passing_score.required'   => 'Nilai minimal lulus (KKM) wajib diisi.',
            'passing_score.between'    => 'KKM harus antara 0 dan 100.',
            'max_violations.between'   => 'Batas pelanggaran harus antara 1 dan 20.',
            'kode_akses.required_if'   => 'Isi kode akses, atau pilih "Buat otomatis".',
            'kode_akses.regex'         => 'Kode akses harus 4–10 huruf/angka tanpa spasi.',
            'kode_akses.unique'        => 'Kode akses sudah dipakai kuis lain.',
            'jadwal_kelas.*.start_at.date' => 'Format waktu mulai kelas tidak valid.',
            'jadwal_kelas.*.end_at.date'   => 'Format waktu selesai kelas tidak valid.',
        ]);

        $jadwalKelas = $this->jadwalKelasValid($quiz, $data['jadwal_kelas'] ?? []);

        $quiz->fill([
            'start_at'          => ! empty($data['start_at']) ? Carbon::parse($data['start_at']) : null,
            'end_at'            => ! empty($data['end_at']) ? Carbon::parse($data['end_at']) : null,
            'duration_minutes'  => $data['duration_minutes'] ?? null,
            'passing_score'     => $data['passing_score'],
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options'   => $request->boolean('shuffle_options'),
        ]);
        $quiz->max_violations = $data['max_violations'];

        $quiz->access_code = match ($data['mode_kode']) {
            'tanpa'    => null,
            'manual'   => $data['kode_akses'],
            'otomatis' => $quiz->access_code && ! $request->boolean('ganti_kode') ? $quiz->access_code : $this->kodeBaru(),
        };

        DB::transaction(function () use ($quiz, $jadwalKelas) {
            $quiz->save();

            foreach ($jadwalKelas as $kelasId => $jadwal) {
                $quiz->kelas()->updateExistingPivot($kelasId, $jadwal);
            }
        });
        AuditLog::record($request->user(), 'update_pengaturan_kuis', 'quizzes', $quiz->id, $request->ip());

        return redirect()->route('guru.kuis.pengaturan', $quiz)->with('success', 'Pengaturan ujian disimpan.');
    }

    public function publish(Request $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        if (! $quiz->kelas()->exists()) {
            return back()->with('error', 'Pilih kelas yang akan mengerjakan kuis ini terlebih dahulu (menu Edit Info).');
        }

        $soal = $quiz->questions()->with('options')->get();

        if ($soal->isEmpty()) {
            return back()->with('error', 'Kuis belum punya soal. Tambahkan minimal satu soal sebelum dipublikasikan.');
        }

        $bermasalah = $soal->values()
            ->filter(fn ($s) => $s->options->where('is_correct', true)->count() !== 1 || $s->options->count() < 2)
            ->keys()->map(fn ($i) => $i + 1);

        if ($bermasalah->isNotEmpty()) {
            return back()->with('error', 'Soal nomor ' . $bermasalah->implode(', ') . ' harus punya minimal 2 pilihan dan tepat 1 jawaban benar.');
        }

        $quiz->update(['status' => 'published']);
        AuditLog::record($request->user(), 'publish_kuis', 'quizzes', $quiz->id, $request->ip());

        return back()->with('success', 'Kuis dipublikasikan. Siswa sekarang bisa melihat dan mengerjakannya sesuai jadwal.');
    }

    public function tutup(Request $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        $quiz->update(['status' => 'draft']);
        AuditLog::record($request->user(), 'tutup_kuis', 'quizzes', $quiz->id, $request->ip());

        return back()->with('success', 'Kuis ditutup dan kembali menjadi draft. Siswa tidak bisa membukanya lagi.');
    }

    /**
     * @param  array<int|string, array{start_at?: ?string, end_at?: ?string}>  $input
     * @return array<int, array{start_at: ?Carbon, end_at: ?Carbon}>
     */
    private function jadwalKelasValid(Quiz $quiz, array $input): array
    {
        $kelasKuis = $quiz->kelas()->pluck('kelas.nama', 'kelas.id');
        $hasil = [];
        $galat = [];

        foreach ($input as $kelasId => $jadwal) {
            $kelasId = (int) $kelasId;

            if (! $kelasKuis->has($kelasId)) {
                continue;
            }

            $mulai = ! empty($jadwal['start_at']) ? Carbon::parse($jadwal['start_at']) : null;
            $selesai = ! empty($jadwal['end_at']) ? Carbon::parse($jadwal['end_at']) : null;

            if ($mulai && $selesai && $selesai->lte($mulai)) {
                $galat["jadwal_kelas.$kelasId.end_at"] = 'Waktu selesai kelas ' . $kelasKuis[$kelasId] . ' harus setelah waktu mulai.';
            }

            $hasil[$kelasId] = ['start_at' => $mulai, 'end_at' => $selesai];
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return $hasil;
    }

    private function kodeBaru(): string
    {
        do {
            $kode = '';
            for ($i = 0; $i < 6; $i++) {
                $kode .= self::HURUF_KODE[random_int(0, strlen(self::HURUF_KODE) - 1)];
            }
        } while (Quiz::where('access_code', $kode)->exists());

        return $kode;
    }
}
