<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\UnlockToken;
use App\Models\User;
use Illuminate\Http\Request;

class SiswaBannedController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $banned = User::query()
            ->from('users as u')
            ->leftJoin('siswa as s', 's.user_id', '=', 'u.id')
            ->leftJoin('kelas as k', 'k.id', '=', 's.kelas_id')
            ->where('u.role', 'siswa')
            ->where('u.is_banned', true)
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . mb_strtolower($q) . '%';
                $query->where(function ($w) use ($like) {
                    $w->whereRaw('LOWER(u.name) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(u.email) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(s.nama_lengkap) LIKE ?', [$like])
                      ->orWhere('s.nis', 'like', $like);
                });
            })
            ->orderByDesc('u.banned_at')
            ->select('u.*', 's.nama_lengkap', 's.nis', 'k.nama as kelas')
            ->paginate(15)
            ->withQueryString();

        $tokenAktif = UnlockToken::whereIn('student_id', $banned->pluck('id'))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->get()
            ->keyBy('student_id');

        return view('admin.banned.index', compact('banned', 'q', 'tokenAktif'));
    }

    public function unlock(Request $request, User $siswa)
    {
        abort_unless($siswa->role === 'siswa' && $siswa->is_banned, 404);

        $siswa->unban(resetJumlah: true);

        AuditLog::record($request->user(), 'unlock_siswa', 'users', $siswa->id, $request->ip());

        return back()->with('success', "Siswa {$siswa->name} berhasil di-unlock.");
    }

    public function unlockAll(Request $request)
    {
        $siswa = User::where('role', 'siswa')->where('is_banned', true)->get();

        foreach ($siswa as $s) {
            $s->unban(resetJumlah: true);
            AuditLog::record($request->user(), 'unlock_siswa', 'users', $s->id, $request->ip());
        }

        return back()->with('success', "{$siswa->count()} siswa berhasil di-unlock.");
    }

    public function token(Request $request, User $siswa)
    {
        abort_unless($siswa->role === 'siswa', 404);

        if (! $siswa->is_banned) {
            return back()->with('error', "Siswa {$siswa->name} tidak sedang diblokir.");
        }

        $token = UnlockToken::issueFor($siswa, $request->user());

        AuditLog::record($request->user(), 'issue_unlock_token', 'unlock_tokens', $token->id, $request->ip());

        return back()->with('token_baru', [
            'nama'    => $siswa->siswa?->nama_lengkap ?? $siswa->name,
            'token'   => $token->token,
            'berlaku' => $token->expires_at->translatedFormat('H:i'),
        ]);
    }
}
