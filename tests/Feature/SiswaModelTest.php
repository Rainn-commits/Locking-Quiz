<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiswaModelTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_relasi_dan_bantuan_model_siswa(): void
    {
        $jurusan = DB::table('jurusan')->insertGetId(['kode' => 'AK', 'nama' => 'Akuntansi', 'created_at' => now(), 'updated_at' => now()]);
        $tingkat = DB::table('tingkat_kelas')->where('angka', 11)->value('id') ?? DB::table('tingkat_kelas')->insertGetId(['angka' => 11, 'romawi' => 'XI']);
        $kelas = Kelas::find(DB::table('kelas')->insertGetId(['jurusan_id' => $jurusan, 'tingkat_id' => $tingkat, 'nomor' => 2, 'nama' => 'XI AK 2', 'created_at' => now(), 'updated_at' => now()]));

        $siswa = Siswa::factory()->diKelas($kelas)->biodataLengkap()->create(['nama_lengkap' => 'Sari']);
        $this->assertSame('siswa', $siswa->user->role);
        $this->assertSame('XI AK 2', $siswa->kelas->nama);
        $this->assertSame('Akuntansi', $siswa->jurusan->nama);
        $this->assertSame('XI', $siswa->tingkat->romawi);
        $this->assertSame(100, $siswa->persenBiodata());
        $this->assertTrue($siswa->biodata_lengkap);

        /** @var User $user */
        $user = $siswa->user;
        $this->assertSame($siswa->id, $user->siswa->id);
        $this->assertSame([$siswa->id], $kelas->siswa()->pluck('id')->all());
        $this->assertSame(1, Siswa::biodataLengkap()->diKelas($kelas->id)->count());

        $guru = User::factory()->guru()->create();
        $untukKelas = Quiz::factory()->for($guru, 'creator')->create();
        $untukKelas->kelas()->sync([$kelas->id]);
        Quiz::factory()->for($guru, 'creator')->create();
        $this->assertSame([$untukKelas->id], $siswa->kuisTersedia()->pluck('id')->all());

        $untukKelas->attempts()->create(['user_id' => $user->id, 'started_at' => now(), 'total_questions' => 1]);
        $this->assertSame(1, $siswa->attempts()->count());

        $this->assertSame(40, Siswa::factory()->make(['langkah' => 2])->persenBiodata());
        $this->assertNull(User::factory()->guru()->create()->siswa);
    }
}
