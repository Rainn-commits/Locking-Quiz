<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public const AKSI = [
        'login'                  => 'Login',
        'logout'                 => 'Logout',
        'ganti_password'         => 'Ganti Password',
        'reset_password'         => 'Reset Password',

        'create_guru'            => 'Tambah Guru',
        'update_guru'            => 'Ubah Guru',
        'verify_guru'            => 'Verifikasi Guru',
        'delete_guru'            => 'Hapus Guru',

        'create_jurusan'         => 'Tambah Jurusan',
        'update_jurusan'         => 'Ubah Jurusan',
        'delete_jurusan'         => 'Hapus Jurusan',
        'create_kelas'           => 'Tambah Kelas',
        'update_kelas'           => 'Ubah Kelas',
        'delete_kelas'           => 'Hapus Kelas',
        'import_siswa'           => 'Impor Siswa',

        'create_mapel'           => 'Tambah Mata Pelajaran',
        'update_mapel'           => 'Ubah Mata Pelajaran',
        'delete_mapel'           => 'Hapus Mata Pelajaran',

        'publish_kuis'           => 'Terbitkan Kuis',
        'tutup_kuis'             => 'Tutup Kuis',
        'update_pengaturan_kuis' => 'Ubah Pengaturan Kuis',
        'create_soal'            => 'Tambah Soal',
        'update_soal'            => 'Ubah Soal',
        'delete_soal'            => 'Hapus Soal',

        'auto_ban'               => 'Banned Otomatis',
        'unlock_siswa'           => 'Unlock Siswa',
        'override_unlock'        => 'Override Unlock',
        'issue_unlock_token'     => 'Terbitkan Unlock Token',
        'redeem_unlock_token'    => 'Pakai Unlock Token',
    ];

    public static function label(string $aksi): string
    {
        return self::AKSI[$aksi] ?? ucwords(str_replace(['_', '-'], ' ', $aksi));
    }

    public function index(Request $request)
    {
        $q    = trim((string) $request->query('q'));
        $aksi = (string) $request->query('aksi');
        $dari = $request->date('dari');
        $sampai = $request->date('sampai');

        $log = AuditLog::with('user:id,name,email,role')
            ->when($aksi !== '', fn ($query) => $query->where('action', $aksi))
            ->when($dari, fn ($query, $d) => $query->where('created_at', '>=', $d->startOfDay()))
            ->when($sampai, fn ($query, $d) => $query->where('created_at', '<=', $d->endOfDay()))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . mb_strtolower($q) . '%';
                $query->whereHas('user', function ($w) use ($like) {
                    $w->whereRaw('LOWER(name) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $daftarAksi = AuditLog::query()->distinct()->orderBy('action')->pluck('action')
            ->mapWithKeys(fn ($a) => [$a => self::label($a)])
            ->sort();

        return view('admin.audit.index', [
            'log'        => $log,
            'q'          => $q,
            'aksi'       => $aksi,
            'dari'       => $dari?->format('Y-m-d'),
            'sampai'     => $sampai?->format('Y-m-d'),
            'daftarAksi' => $daftarAksi,
        ]);
    }
}
