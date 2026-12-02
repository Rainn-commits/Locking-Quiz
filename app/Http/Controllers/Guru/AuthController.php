<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        $user = Auth::guard('web')->user();

        if ($user?->role === 'guru' && $user->status === 'active') {
            return redirect()->route('guru.dashboard');
        }

        return view('guru.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('email', $data['email'])->where('role', 'guru')->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        if ($user->status !== 'active') {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Akun belum diverifikasi atau tidak aktif.']);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLog::record($user, 'login', 'users', $user->id, $request->ip());

        return redirect()->intended(route('guru.dashboard'));
    }

    public function logout(Request $request)
    {
        $user = Auth::guard('web')->user();
        if ($user) {
            AuditLog::record($user, 'logout', 'users', $user->id, $request->ip());
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('guru.login')->with('success', 'Berhasil logout.');
    }
}
