<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SiswaQuizController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $kelasId = Quiz::kelasIdSiswa($request->user());

        $quizzes = $this->kuisTersedia($request)
            ->when($request->filled('mapel'), fn (Builder $q) => $q->whereRaw('lower(subject) = lower(?)', [trim((string) $request->query('mapel'))]))
            ->withCount('questions')
            ->latest()
            ->get();

        $attempts = $request->user()->attempts()
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->latest('id')
            ->get()
            ->keyBy('quiz_id');

        return response()->json([
            'quizzes' => $quizzes->map(fn (Quiz $quiz): array => array_merge($quiz->toArray(), $this->jadwalSiswa($quiz, $kelasId), [
                'nama_guru'    => $quiz->creator?->name,
                'last_attempt' => $this->attemptSummary($attempts->get($quiz->id)),
            ]))->values(),
        ]);
    }

    public function show(Request $request, Quiz $quiz): JsonResponse
    {
        abort_unless($quiz->bisaDikerjakanSekarangOleh($request->user()), 404);

        $quiz->loadCount('questions')->load(['kelas:kelas.id,kelas.nama', 'creator:id,name']);

        $attempt = $request->user()->attempts()
            ->where('quiz_id', $quiz->id)
            ->latest('id')
            ->first();

        return response()->json([
            'quiz' => array_merge($quiz->toArray(), $this->jadwalSiswa($quiz, Quiz::kelasIdSiswa($request->user())), [
                'nama_guru'    => $quiz->creator?->name,
                'last_attempt' => $this->attemptSummary($attempt),
            ]),
        ]);
    }

    public function mapel(Request $request): JsonResponse
    {
        $user = $request->user();
        $quizzes = $this->kuisTersedia($request)->setEagerLoads([])->get(['quizzes.id', 'quizzes.subject']);

        $selesai = $user->attempts()
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->whereNotNull('submitted_at')
            ->get(['quiz_id', 'is_passed'])
            ->groupBy('quiz_id');

        $kelas = $user->siswa?->kelas;

        $mapel = $quizzes
            ->groupBy(fn (Quiz $q) => mb_strtolower(trim($q->subject)))
            ->map(function (Collection $kuisMapel) use ($selesai, $kelas): array {
                $nama = $kuisMapel->first()->subject;
                $jumlah = $kuisMapel->count();
                $dikerjakan = $kuisMapel->filter(fn (Quiz $q) => $selesai->has($q->id));
                $lulus = $dikerjakan->filter(fn (Quiz $q) => $selesai->get($q->id)->contains('is_passed', true));

                return [
                    'nama'             => $nama,
                    'gambar_url'       => Subject::imageUrlFor($nama),
                    'kelas'            => $kelas ? ['id' => $kelas->id, 'nama' => $kelas->nama] : null,
                    'jumlah_kuis'      => $jumlah,
                    'jumlah_dikerjakan' => $dikerjakan->count(),
                    'jumlah_lulus'     => $lulus->count(),
                    'progres_persen'   => (int) round($dikerjakan->count() / $jumlah * 100),
                ];
            })
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return response()->json(['mapel' => $mapel]);
    }

    private function kuisTersedia(Request $request): Builder
    {
        $now = Carbon::now();

        return Quiz::query()
            ->untukSiswa($request->user())
            ->with(['kelas:kelas.id,kelas.nama', 'creator:id,name'])
            ->where('status', 'published')
            ->dalamJadwalUntukSiswa($request->user(), $now);
    }

    /**
     * @return array<string, mixed>
     */
    private function jadwalSiswa(Quiz $quiz, ?int $kelasId): array
    {
        $jadwal = $quiz->jadwalUntukKelas($kelasId);

        return [
            'start_at' => $jadwal['start_at']?->format('Y-m-d H:i:s'),
            'end_at'   => $jadwal['end_at']?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function attemptSummary(?QuizAttempt $attempt): ?array
    {
        if (! $attempt) {
            return null;
        }

        return [
            'id' => $attempt->id,
            'score' => $attempt->score,
            'is_passed' => $attempt->is_passed,
            'started_at' => $attempt->started_at,
            'submitted_at' => $attempt->submitted_at,
        ];
    }
}
