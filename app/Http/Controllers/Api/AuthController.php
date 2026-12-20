<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetOtp;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;


class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        // $data = $request->validate([
        //     'name'     => ['required', 'string', 'max:255'],
        //     'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
        //     'password' => ['required', 'string', 'min:8', 'confirmed'],
        //     // id biodata dari POST /api/biodata (tombol "Mulai"), agar biodata tersambung ke akun ini.
        //     'siswa_id' => ['nullable', 'integer'],
        // ]);

        // $siswaId = $data['siswa_id'] ?? null;
        // unset($data['siswa_id']);

        // $user = DB::transaction(function () use ($data, $siswaId) {
        //     $biodata = null;

        //     if ($siswaId) {
        //         $biodata = Siswa::query()->lockForUpdate()->find($siswaId);

        //         if (! $biodata) {
        //             throw ValidationException::withMessages(['siswa_id' => ['Data biodata tidak ditemukan.']]);
        //         }
        //         if ($biodata->user_id) {
        //             throw ValidationException::withMessages(['siswa_id' => ['Biodata ini sudah terhubung dengan akun lain.']]);
        //         }
        //     }

        //     $user = User::create($data + ['role' => 'siswa']);
        //     $biodata?->update(['user_id' => $user->id]);

        //     return $user;
        // });

        // $token = $user->createToken('mobile')->plainTextToken;

        // return response()->json([
        //     'message' => 'Registrasi berhasil',
        //     'user'    => $user->load('siswa.kelas:id,nama'),
        //     'token'   => $token,
        // ], 201);
    // }
       $data = $request->validate([
        'biodata_id' => ['required', 'integer', 'exists:siswa,id'],
        'email'      => ['required', 'email', 'max:255', 'unique:users,email'],
        'password'   => ['required', 'string', 'min:8', 'confirmed'],
    ], [
        'email.unique'       => 'Email ini sudah terdaftar.',
        'password.min'       => 'Password minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi password tidak cocok.',
        'biodata_id.exists'  => 'Biodata tidak ditemukan. Ulangi onboarding.',
    ]);

      $user = DB::transaction(function () use ($data) {
        $siswa = Siswa::whereKey($data['biodata_id'])->lockForUpdate()->firstOrFail();

        if ($siswa->user_id !== null) {
            throw ValidationException::withMessages([
                'biodata_id' => ['Biodata ini sudah terhubung ke sebuah akun.'],
            ]);
        }

        if (! $siswa->biodata_lengkap) {
            throw ValidationException::withMessages([
                'biodata_id' => ['Biodata belum lengkap. Selesaikan onboarding dulu.'],
            ]);
        }

        $user = User::create([
            'name'     => $siswa->nama_lengkap,
            'email'    => $data['email'],
            'password' => $data['password'], // di-hash oleh cast 'hashed'
            'role'     => 'siswa',
        ]);

        $siswa->forceFill(['user_id' => $user->id])->save();

        return $user;
    });

    return response()->json([
        'message' => 'Registrasi berhasil',
        'user'    => $this->userPayload($user),
        'token'   => $user->createToken('mobile')->plainTextToken,
    ], 201);
}

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

            if ($user->role !== 'siswa') {
            throw ValidationException::withMessages([
                'email' => ['Akun ini masuk lewat versi web.'],
            ]);
        }

        if ($user->is_banned) {
            throw ValidationException::withMessages([
                'email' => ['Akun ini diblokir. Hubungi guru atau admin.'],
            ]);
        }

        return response()->json([
            'message' => 'Login berhasil',
            'user'    => $this->userPayload($user),
            'token'   => $user->createToken('mobile')->plainTextToken,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->load('siswa.kelas:id,nama')]);

        $user = $request->user();

        if ($user->is_banned) {
            return response()->json(['message' => 'Akun ini diblokir.'], 403);
        }

        return response()->json(['user' => $this->userPayload($user)]);
        // return response()->json(['user' => $request->user()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }
    public function forgotPassword(Request $request): JsonResponse
    {
        return $this->kirimOtpNetral($request);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        return $this->kirimOtpNetral($request);
    }

    private function kirimOtpNetral(Request $request): JsonResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'email']],
            ['email.email' => 'Format email tidak valid.']
        );

        $user = $this->cariUserUntukReset($data['email']);

        if ($user) {
            $this->sendOtpEmail($user);
        }

        return response()->json(['message' => 'Jika email terdaftar, OTP telah dikirim.']);
    }public function verifyOtp(Request $request): JsonResponse
{
    $data = $request->validate([
        'email' => ['required', 'email'],
        'otp'   => ['required', 'string', 'digits:6'],
    ], [
        'email.email' => 'Format email tidak valid.',
        'otp.digits'  => 'OTP harus 6 digit.',
    ]);

    $user = $this->cariUserUntukReset($data['email']);

    if (! $user) {
        throw ValidationException::withMessages([
            'otp' => ['OTP tidak ditemukan atau sudah kedaluwarsa.'],
        ]);
    }

    $otp = $this->ambilOtpAktif($user);
    $this->validasiOtp($otp, $data['otp']);

    $otp->update(['verified_at' => now()]);

    return response()->json(['message' => 'OTP berhasil diverifikasi.']);
}
public function resetPassword(Request $request): JsonResponse
{
    $data = $request->validate([
        'email'    => ['required', 'email'],
        'otp'      => ['required', 'string', 'digits:6'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ], [
        'email.email'        => 'Format email tidak valid.',
        'otp.digits'         => 'OTP harus 6 digit.',
        'password.min'       => 'Password minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi password tidak cocok.',
    ]);

    $user = $this->cariUserUntukReset($data['email']);

    if (! $user) {
        throw ValidationException::withMessages([
            'otp' => ['OTP tidak ditemukan atau sudah kedaluwarsa.'],
        ]);
    }

    $otp = $this->ambilOtpAktif($user);
    $this->validasiOtp($otp, $data['otp']);

    if (! $otp->verified_at) {
        throw ValidationException::withMessages([
            'otp' => ['OTP belum diverifikasi.'],
        ]);
    }

    $user->resetPassword($data['password']);
    $otp->update(['used' => true]);

    return response()->json(['message' => 'Password berhasil direset.']);
}
    private function sendOtpEmail(User $user): void
    {

        $terakhir = PasswordResetOtp::where('user_id', $user->id)->latest()->first();
        if ($terakhir && $terakhir->created_at->gt(now()->subSeconds(60))) {
            return;
        }
        PasswordResetOtp::where('user_id', $user->id)
            ->where('used', false)
            ->update(['used' => true]);        
            $kode = (string) random_int(100000, 999999);
            PasswordResetOtp::create([
                'user_id' => $user->id,
                'otp_hash' => Hash::make($kode),
                'expires_at' => now()->addMinutes(10),
                'attempts' => 0,
                'used' => false,
            ]);
            Mail::raw("Kode OTP reset password kamu: {$kode}. Berlaku 10 menit.", function ($message) use (
                $user) {
                $message->to($user->email)->subject('Kode OTP Reset Password');
            });
    }

    private function ambilOtpAktif(User $user): PasswordResetOtp
    {
        $otp = PasswordResetOtp::where('user_id', $user->id)
            ->where('used', false)
            ->latest()
            ->first();

        if (! $otp) {
            throw ValidationException::withMessages([
                'otp' => ['OTP tidak ditemukan atau sudah kedaluwarsa.'],
            ]);
        }

        return $otp;
    }

    private function validasiOtp(PasswordResetOtp $otp, string $kode): void
    {
        if ($otp->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp' => ['Kode kadaluwarsa.'],
            ]);
        }

        if ($otp->attempts >= 5) {
            $otp->update(['used' => true]);
            throw ValidationException::withMessages([
                'otp' => ['Terlalu banyak percobaan, minta OTP baru.'],
            ]);
        }

        if (! Hash::check($kode, $otp->otp_hash)) {
            $otp->increment('attempts');
            throw ValidationException::withMessages([
                'otp' => ['OTP salah.'],
            ]);
        }
    }

        private function userPayload(User $user): array
    {
        $siswa = DB::table('v_biodata_siswa')
            ->where('user_id', $user->id)
            ->first();

        return array_merge($user->toArray(), ['siswa' => $siswa]);
    }

    private function cariUserUntukReset(string $email): ?User
{
    $user = User::where('email', $email)->first();

    return ($user && $user->bisaDiresetPassword()) ? $user : null;
}
}
