<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class AkunController extends Controller
{
    public function editPassword(Request $request)
    {
        return view('akun.password', ['panel' => $this->panel($request)]);
    }

    public function updatePassword(Request $request)
    {
        $panel = $this->panel($request);
        $user = $request->user();

        $data = $request->validate([
            'password_lama' => ['required', 'current_password:web'],
            'password'      => ['required', 'confirmed', 'different:password_lama', Password::min(8)->letters()->numbers()],
        ], [
            'password_lama.required'         => 'Password lama wajib diisi.',
            'password_lama.current_password' => 'Password lama salah.',
            'password.required'              => 'Password baru wajib diisi.',
            'password.confirmed'             => 'Konfirmasi password baru tidak sama.',
            'password.different'             => 'Password baru harus berbeda dari password lama.',
            'password.min'                   => 'Password baru minimal 8 karakter.',
            'password.letters'               => 'Password baru harus mengandung huruf.',
            'password.numbers'               => 'Password baru harus mengandung angka.',
        ]);

        $user->resetPassword($data['password']);

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $request->session()->regenerate();
        AuditLog::record($user, 'ganti_password', 'users', $user->id, $request->ip());

        return redirect()->route($panel . '.akun.password')
            ->with('success', 'Password berhasil diganti. Akun ini otomatis keluar dari perangkat lain.');
    }

    private function panel(Request $request): string
    {
        return str_starts_with((string) $request->route()?->getName(), 'admin.') ? 'admin' : 'guru';
    }
}
