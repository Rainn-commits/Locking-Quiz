<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(['profil' => $this->profil($request->user())]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max'      => 'Nama maksimal 150 karakter.',
        ]);

        $user = $request->user();
        $nama = trim($data['nama']);

        DB::transaction(function () use ($user, $nama) {
            $user->update(['name' => $nama]);
            DB::table('siswa')->where('user_id', $user->id)->update(['nama_lengkap' => $nama, 'updated_at' => now()]);
        });

        return response()->json(['message' => 'Profil berhasil diperbarui.', 'profil' => $this->profil($user->fresh())]);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'password_lama' => 'required|string',
            'password'      => 'required|string|min:8|confirmed|different:password_lama',
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password.required'      => 'Password baru wajib diisi.',
            'password.min'           => 'Password baru minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password baru tidak sama.',
            'password.different'     => 'Password baru harus berbeda dari password lama.',
        ]);

        $user = $request->user();

        if (! Hash::check($data['password_lama'], $user->password)) {
            return response()->json([
                'message' => 'Password lama salah.',
                'errors'  => ['password_lama' => ['Password lama salah.']],
            ], 422);
        }

        $user->update(['password' => $data['password']]);
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password berhasil diganti.']);
    }

    private function profil($user): array
    {
        $biodata = DB::table('siswa')
            ->leftJoin('jurusan', 'jurusan.id', '=', 'siswa.jurusan_id')
            ->leftJoin('tingkat_kelas', 'tingkat_kelas.id', '=', 'siswa.tingkat_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.kelas_id')
            ->where('siswa.user_id', $user->id)
            ->first([
                'siswa.nama_lengkap', 'siswa.nis', 'siswa.biodata_lengkap',
                'jurusan.nama as jurusan', 'tingkat_kelas.romawi as tingkat', 'kelas.nama as kelas',
            ]);

        return [
            'id'                 => $user->id,
            'nama'               => $user->name,
            'email'              => $user->email,
            'terkunci'           => (bool) $user->is_banned,
            'jumlah_pelanggaran' => (int) $user->jumlah_pelanggaran,
            'biodata'            => $biodata ? [
                'nama_lengkap' => $biodata->nama_lengkap,
                'nis'          => $biodata->nis,
                'jurusan'      => $biodata->jurusan,
                'tingkat'      => $biodata->tingkat,
                'kelas'        => $biodata->kelas,
                'lengkap'      => (bool) $biodata->biodata_lengkap,
            ] : null,
        ];
    }
}
