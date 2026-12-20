<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizViolation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PelanggaranController extends Controller
{
    private const JEDA_KIRIM_ULANG = 2;

    public function store(Request $request, QuizAttempt $attempt)
    {
        $siswa = $request->user();
        abort_unless($attempt->user_id === $siswa->id, 404);

        $data = $request->validate([
            'jenis'      => ['required', Rule::in(array_keys(QuizViolation::JENIS))],
            'keterangan' => 'nullable|string|max:255',
        ], [
            'jenis.required' => 'Jenis pelanggaran wajib diisi.',
            'jenis.in'       => 'Jenis pelanggaran harus salah satu dari: ' . implode(', ', array_keys(QuizViolation::JENIS)) . '.',
        ]);

        $menit = $attempt->quiz->duration_minutes;
        $waktuHabis = $menit !== null && $attempt->started_at->copy()->addMinutes($menit)->isPast();

        if ($attempt->submitted_at || $waktuHabis) {
            return response()->json(['message' => 'Kuis sudah dikumpulkan atau waktu habis.'], 422);
        }
        if ($siswa->is_banned) {
            return $this->terkunci($attempt);
        }

        $maks = (int) ($attempt->quiz->max_violations ?? Quiz::DEFAULT_MAKS_PELANGGARAN);

        $jumlah = DB::transaction(function () use ($attempt, $siswa, $data) {
            QuizAttempt::whereKey($attempt->id)->lockForUpdate()->first();

            $detail = $data['keterangan'] ?? null;

            $sudahAda = $detail !== null && $attempt->violations()
                ->where('type', $data['jenis'])
                ->where('detail', $detail)
                ->where('created_at', '>=', now()->subSeconds(self::JEDA_KIRIM_ULANG))
                ->exists();

            if (! $sudahAda) {
                $attempt->violations()->create([
                    'user_id' => $siswa->id,
                    'type'    => $data['jenis'],
                    'detail'  => $detail,
                ]);
                $siswa->increment('jumlah_pelanggaran');
            }

            return $attempt->violations()->count() - (int) $attempt->violation_offset;
        });

        if ($jumlah >= $maks) {
            $siswa->ban();
            AuditLog::record($siswa, 'auto_ban', 'users', $siswa->id, $request->ip());

            return $this->terkunci($attempt);
        }

        $sisa = $maks - $jumlah;

        return response()->json([
            'message'            => "Pelanggaran tercatat. Sisa toleransi: {$sisa} kali lagi sebelum akun terkunci.",
            'terkunci'           => false,
            'jumlah_pelanggaran' => $jumlah,
            'maks_pelanggaran'   => $maks,
            'sisa_toleransi'     => $sisa,
        ]);
    }

    private function terkunci(QuizAttempt $attempt)
    {
        return response()->json([
            'message'            => 'Akun kamu terkunci karena melanggar aturan ujian. Minta unlock token ke guru/pengawas, lalu masukkan lewat menu Buka Kunci.',
            'terkunci'           => true,
            'attempt_id'         => $attempt->id,
            'jumlah_pelanggaran' => max(0, $attempt->violations()->count() - (int) $attempt->violation_offset),
            'maks_pelanggaran'   => (int) ($attempt->quiz->max_violations ?? Quiz::DEFAULT_MAKS_PELANGGARAN),
        ], 423);
    }
}
