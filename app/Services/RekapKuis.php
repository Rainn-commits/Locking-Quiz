<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizViolation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RekapKuis
{
    public const STATUS = [
        'mengerjakan' => 'Sedang mengerjakan',
        'waktu_habis' => 'Waktu habis',
        'selesai'     => 'Selesai',
    ];

    public function __construct(private Quiz $quiz, private ?int $kelasId = null)
    {
    }

    public function peserta(): Collection
    {
        $attempts = QuizAttempt::query()
            ->where('quiz_id', $this->quiz->id)
            ->with('user:id,name,email,is_banned')
            ->withCount('violations')
            ->orderBy('id')
            ->get();

        if ($attempts->isEmpty()) {
            return collect();
        }

        $siswa = $this->dataSiswa($attempts->pluck('user_id')->unique()->all());

        $dijawab = DB::table('quiz_attempt_answers')
            ->whereIn('quiz_attempt_id', $attempts->pluck('id'))
            ->whereNotNull('question_option_id')
            ->groupBy('quiz_attempt_id')
            ->selectRaw('quiz_attempt_id, count(*) as jumlah')
            ->pluck('jumlah', 'quiz_attempt_id');

        return $attempts
            ->groupBy('user_id')
            ->map(function (Collection $milikSiswa) use ($siswa, $dijawab) {
                /** @var QuizAttempt $a */
                $a = $milikSiswa->last();
                $s = $siswa->get($a->user_id);

                return (object) [
                    'attempt_id'   => $a->id,
                    'user_id'      => $a->user_id,
                    'nama'         => $s->nama_lengkap ?? $a->user?->name ?? '—',
                    'email'        => $a->user?->email,
                    'nis'          => $s->nis ?? null,
                    'kelas_id'     => $s->kelas_id ?? null,
                    'kelas'        => $s->kelas_nama ?? null,
                    'status'       => $this->status($a),
                    'mulai'        => $a->started_at,
                    'selesai'      => $a->submitted_at,
                    'sisa_detik'   => $a->submitted_at ? null : $this->sisaDetik($a),
                    'dijawab'      => (int) ($dijawab[$a->id] ?? 0),
                    'benar'        => $a->correct_answers,
                    'total_soal'   => $a->total_questions,
                    'nilai'        => $a->score,
                    'lulus'        => $a->is_passed,
                    'pelanggaran'  => $a->violations_count,
                    'terkunci'     => (bool) $a->user?->is_banned,
                    'percobaan'    => $milikSiswa->count(),
                ];
            })
            ->when($this->kelasId, fn ($c) => $c->where('kelas_id', $this->kelasId))
            ->sortBy(fn ($r) => [$r->kelas ?? 'zzz', mb_strtolower($r->nama)])
            ->values();
    }

    public function ringkasan(?Collection $peserta = null): array
    {
        $peserta ??= $this->peserta();
        $selesai = $peserta->where('status', 'selesai');
        $nilai = $selesai->pluck('nilai')->filter(fn ($n) => $n !== null);

        return [
            'peserta'     => $peserta->count(),
            'mengerjakan' => $peserta->where('status', 'mengerjakan')->count(),
            'selesai'     => $selesai->count(),
            'lulus'       => $selesai->where('lulus', true)->count(),
            'tidak_lulus' => $selesai->where('lulus', false)->count(),
            'rata_rata'   => $nilai->isEmpty() ? null : round($nilai->avg(), 1),
            'tertinggi'   => $nilai->max(),
            'terendah'    => $nilai->min(),
            'pelanggaran' => $peserta->sum('pelanggaran'),
            'terkunci'    => $peserta->where('terkunci', true)->count(),
        ];
    }

    public function belumMengerjakan(?Collection $peserta = null): Collection
    {
        if (! $this->kelasId) {
            return collect();
        }

        $peserta ??= $this->peserta();

        return DB::table('siswa')
            ->join('users', 'users.id', '=', 'siswa.user_id')
            ->where('siswa.kelas_id', $this->kelasId)
            ->whereNotIn('siswa.user_id', $peserta->pluck('user_id')->all() ?: [0])
            ->orderByRaw('LOWER(COALESCE(siswa.nama_lengkap, users.name))')
            ->get(['siswa.user_id', 'siswa.nis', DB::raw('COALESCE(siswa.nama_lengkap, users.name) as nama')]);
    }

    public function pelanggaran(int $batas = 200): Collection
    {
        $daftar = QuizViolation::query()
            ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_violations.quiz_attempt_id')
            ->where('quiz_attempts.quiz_id', $this->quiz->id)
            ->with('user:id,name')
            ->orderByDesc('quiz_violations.created_at')
            ->orderByDesc('quiz_violations.id')
            ->limit($batas)
            ->get(['quiz_violations.*']);

        $siswa = $this->dataSiswa($daftar->pluck('user_id')->unique()->all());

        return $daftar
            ->map(function (QuizViolation $v) use ($siswa) {
                $s = $siswa->get($v->user_id);

                return (object) [
                    'waktu'    => $v->created_at,
                    'nama'     => $s->nama_lengkap ?? $v->user?->name ?? '—',
                    'nis'      => $s->nis ?? null,
                    'kelas_id' => $s->kelas_id ?? null,
                    'kelas'    => $s->kelas_nama ?? null,
                    'jenis'    => QuizViolation::JENIS[$v->type] ?? $v->type,
                    'detail'   => $v->detail,
                    'id'       => $v->id,
                    'user_id'  => $v->user_id,
                ];
            })
            ->when($this->kelasId, fn ($c) => $c->where('kelas_id', $this->kelasId))
            ->values();
    }

    public function daftarKelas(): Collection
    {
        $tujuan = DB::table('quiz_kelas')
            ->join('kelas', 'kelas.id', '=', 'quiz_kelas.kelas_id')
            ->where('quiz_kelas.quiz_id', $this->quiz->id)
            ->get(['kelas.id', 'kelas.nama']);

        $peserta = DB::table('quiz_attempts')
            ->join('siswa', 'siswa.user_id', '=', 'quiz_attempts.user_id')
            ->join('kelas', 'kelas.id', '=', 'siswa.kelas_id')
            ->where('quiz_attempts.quiz_id', $this->quiz->id)
            ->distinct()
            ->get(['kelas.id', 'kelas.nama']);

        return $tujuan->concat($peserta)->unique('id')->sortBy('nama')->values();
    }

    private function dataSiswa(array $userIds): Collection
    {
        if ($userIds === []) {
            return collect();
        }

        return DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.kelas_id')
            ->whereIn('siswa.user_id', $userIds)
            ->get(['siswa.user_id', 'siswa.nama_lengkap', 'siswa.nis', 'siswa.kelas_id', 'kelas.nama as kelas_nama'])
            ->keyBy('user_id');
    }

    private function status(QuizAttempt $a): string
    {
        if ($a->submitted_at) {
            return 'selesai';
        }

        $sisa = $this->sisaDetik($a);

        return $sisa === 0 ? 'waktu_habis' : 'mengerjakan';
    }

    private function sisaDetik(QuizAttempt $a): ?int
    {
        $menit = $this->quiz->duration_minutes;

        if (! $menit) {
            return null;
        }

        $batas = Carbon::parse($a->started_at)->addMinutes($menit);

        return max(0, (int) now()->diffInSeconds($batas, false));
    }
}
