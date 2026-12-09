<?php

namespace Tests\Concerns;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait SiswaBerkelas
{
    protected int $kelasUji;

    protected function siapkanKelasUji(): void
    {
        $jurusan = DB::table('jurusan')->insertGetId(['kode' => 'UJI', 'nama' => 'Jurusan Uji', 'created_at' => now(), 'updated_at' => now()]);
        $tingkat = DB::table('tingkat_kelas')->where('angka', 10)->value('id')
            ?? DB::table('tingkat_kelas')->insertGetId(['angka' => 10, 'romawi' => 'X']);
        $this->kelasUji = DB::table('kelas')->insertGetId([
            'jurusan_id' => $jurusan, 'tingkat_id' => $tingkat, 'nomor' => 1, 'nama' => 'X Uji 1',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Quiz::created(fn (Quiz $quiz) => $quiz->kelas()->syncWithoutDetaching([$this->kelasUji]));
    }

    protected function siswaBerkelas(array $atribut = []): User
    {
        /** @var User $siswa */
        $siswa = User::factory()->create($atribut + ['role' => 'siswa']);
        DB::table('siswa')->insert([
            'user_id' => $siswa->id, 'nama_lengkap' => $siswa->name, 'kelas_id' => $this->kelasUji,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $siswa;
    }
}
