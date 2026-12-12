<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    // Hanya nama dan email. NIS, jurusan, tingkat, kelas sengaja tidak bisa diubah di sini.
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:2', 'max:150'],
            'email'        => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'email.unique' => 'Email ini sudah terdaftar.',
        ]);

        $nama = trim($data['nama_lengkap']);

        // users.name dan siswa.nama_lengkap harus selalu sama.
        DB::transaction(function () use ($user, $nama, $data) {
            $user->update(['name' => $nama, 'email' => $data['email']]);

            DB::table('siswa')
                ->where('user_id', $user->id)
                ->update(['nama_lengkap' => $nama, 'updated_at' => now()]);
        });

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user'    => $this->userPayload($user->fresh()),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password'      => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        if (! Hash::check($data['password_lama'], $user->password)) {
            throw ValidationException::withMessages([
                'password_lama' => ['Password lama salah.'],
            ]);
        }

        $user->forceFill(['password' => $data['password']])->save(); // di-hash oleh cast

        // Keluarkan perangkat lain, pertahankan token perangkat ini.
        $user->tokens()
            ->where('id', '!=', $user->currentAccessToken()->id)
            ->delete();

        return response()->json(['message' => 'Password berhasil diganti.']);
    }

    private function userPayload(User $user): array
    {
        $siswa = DB::table('v_biodata_siswa')->where('user_id', $user->id)->first();

        return array_merge($user->toArray(), ['siswa' => $siswa]);
    }

    public function updateFoto(Request $request): JsonResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max'      => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
        ]);

        $user = $request->user();
        $lama = $user->foto;

        // Nama file diacak oleh Laravel, bukan dari nama file pengguna.
        $path = $request->file('foto')->store('foto-profil', 'public');
        $user->forceFill(['foto' => $path])->save();

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        return response()->json([
            'message' => 'Foto profil diperbarui.',
            'user'    => $this->userPayload($user->fresh()),
        ]);
    }
}