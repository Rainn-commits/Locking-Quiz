<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\AuditLog;
use App\Models\Quiz;
use App\Models\User;
use App\Services\RekapKuis;
use App\Services\XlsxSederhana;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class HasilKuisController extends Controller
{
    public function index(Request $request, Quiz $quiz)
    {
        Gate::authorize('view', $quiz);

        [$rekap, $kelas] = $this->rekap($request, $quiz);
        $peserta = $rekap->peserta();

        return view('guru.hasil.index', [
            'kuis'        => $quiz->loadCount('questions'),
            'kelas'       => $kelas,
            'daftarKelas' => $rekap->daftarKelas(),
            'peserta'     => $peserta,
            'ringkasan'   => $rekap->ringkasan($peserta),
            'belum'       => $rekap->belumMengerjakan($peserta),
            'pelanggaran' => $rekap->pelanggaran(),
            'status'      => RekapKuis::STATUS,
        ]);
    }

    public function pantau(Request $request, Quiz $quiz)
    {
        Gate::authorize('view', $quiz);

        [$rekap] = $this->rekap($request, $quiz);
        $peserta = $rekap->peserta();

        return response()->json([
            'waktu'       => now()->format('H:i:s'),
            'status_kuis' => $quiz->status,
            'ringkasan'   => $rekap->ringkasan($peserta),
            'mengerjakan' => $peserta->where('status', 'mengerjakan')->values()->map(fn ($p) => [
                'user_id'     => $p->user_id,
                'nama'        => $p->nama,
                'nis'         => $p->nis,
                'kelas'       => $p->kelas,
                'mulai'       => $p->mulai?->format('H:i'),
                'sisa_detik'  => $p->sisa_detik,
                'dijawab'     => $p->dijawab,
                'total_soal'  => $p->total_soal,
                'pelanggaran' => $p->pelanggaran,
                'terkunci'    => $p->terkunci,
                'buka_kunci_url' => $p->terkunci ? route('guru.kuis.hasil.buka-kunci', [$quiz, $p->user_id]) : null,
            ]),
            'pelanggaran_terbaru' => $rekap->pelanggaran(8)->map(fn ($v) => [
                'id'      => $v->id, 
                'user_id' => $v->user_id,                 
                'waktu'   => $v->waktu?->format('H:i:s'),
                'nama'    => $v->nama,
                'kelas'   => $v->kelas,
                'jenis'   => $v->jenis,
            ]),
        ]);
    }

    public function bukaKunci(Request $request, Quiz $quiz, User $siswa)
    {
        Gate::authorize('view', $quiz);

        abort_unless(
            $siswa->role === 'siswa' && $quiz->attempts()->where('user_id', $siswa->id)->exists(),
            404
        );

        if (! $siswa->is_banned) {
            return back()->with('success', "{$siswa->name} tidak sedang terkunci.");
        }

        $siswa->unban();
        AuditLog::record($request->user(), 'unlock_siswa', 'users', $siswa->id, $request->ip());

        if ($request->expectsJson()) {
            return response()->json(['message' => "{$siswa->name} sudah dibuka kuncinya."]);
        }

        return back()->with('success', "{$siswa->name} sudah dibuka kuncinya dan bisa melanjutkan ujian.");
    }

    public function ekspor(Request $request, Quiz $quiz, string $format)
    {
        Gate::authorize('view', $quiz);

        [$rekap, $kelas] = $this->rekap($request, $quiz);
        $peserta = $rekap->peserta();
        $namaFile = 'rekap-' . Str::slug($quiz->title) . ($kelas ? '-' . Str::slug($kelas->nama) : '') . '-' . now()->format('Ymd-His');

        if ($format === 'pdf') {
            return view('guru.hasil.cetak', [
                'kuis'      => $quiz->loadCount('questions'),
                'kelas'     => $kelas,
                'peserta'   => $peserta,
                'ringkasan' => $rekap->ringkasan($peserta),
                'status'    => RekapKuis::STATUS,
                'guru'      => $request->user(),
            ]);
        }

        $judul = ['No', 'Nama', 'NIS', 'Kelas', 'Status', 'Mulai', 'Selesai', 'Benar', 'Jumlah Soal', 'Nilai', 'Keterangan', 'Pelanggaran', 'Percobaan'];
        $baris = $peserta->values()->map(fn ($p, $i) => [
            $i + 1,
            $p->nama,
            (string) ($p->nis ?? ''),
            $p->kelas ?? '',
            RekapKuis::STATUS[$p->status] ?? $p->status,
            $p->mulai?->format('d/m/Y H:i') ?? '',
            $p->selesai?->format('d/m/Y H:i') ?? '',
            $p->status === 'selesai' ? $p->benar : null,
            $p->total_soal,
            $p->nilai,
            $p->status !== 'selesai' ? '' : ($p->lulus ? 'Lulus' : 'Belum lulus'),
            $p->pelanggaran,
            $p->percobaan,
        ])->all();

        if ($format === 'xlsx') {
            return response(XlsxSederhana::buat($quiz->title, $judul, $baris), 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $namaFile . '.xlsx"',
            ]);
        }

        $isi = "\xEF\xBB\xBF";
        foreach (array_merge([$judul], $baris) as $r) {
            $isi .= implode(';', array_map(function ($v) {
                $v = (string) ($v ?? '');
                if ($v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v)) {
                    $v = "'" . $v;
                }

                return '"' . str_replace('"', '""', $v) . '"';
            }, $r)) . "\r\n";
        }

        return response($isi, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '.csv"',
        ]);
    }

    /**
     * @return array{0: RekapKuis, 1: ?Kelas}
     */
    private function rekap(Request $request, Quiz $quiz): array
    {
        $kelas = Kelas::find($request->integer('kelas_id') ?: null);

        return [new RekapKuis($quiz, $kelas?->id), $kelas];
    }
}
