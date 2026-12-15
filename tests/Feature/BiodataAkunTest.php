<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuatPengguna;
use Tests\TestCase;

class BiodataAkunTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;

    private int $jurusan;
    private int $tingkat;
    private int $kelas;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_biodata_siswa');
            DB::statement('CREATE VIEW v_biodata_siswa AS
                SELECT s.id, s.user_id, s.nama_lengkap, s.nis, j.nama AS jurusan, t.romawi AS tingkat, k.nama AS kelas,
                       s.langkah * 20 AS progres_persen, s.biodata_lengkap, s.selesai_at
                FROM siswa s
                LEFT JOIN jurusan j ON j.id = s.jurusan_id
                LEFT JOIN tingkat_kelas t ON t.id = s.tingkat_id
                LEFT JOIN kelas k ON k.id = s.kelas_id');
        }
        $this->jurusan = DB::table('jurusan')->insertGetId(['kode' => 'RPL', 'nama' => 'RPL', 'created_at' => now(), 'updated_at' => now()]);
        $this->tingkat = DB::table('tingkat_kelas')->where('angka', 10)->value('id')
            ?? DB::table('tingkat_kelas')->insertGetId(['angka' => 10, 'romawi' => 'X']);
        $this->kelas = DB::table('kelas')->insertGetId(['jurusan_id' => $this->jurusan, 'tingkat_id' => $this->tingkat, 'nomor' => 1, 'nama' => 'X RPL 1', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function isiBiodata(string $nis = '1234567890'): int
    {
        $id = $this->postJson('/api/biodata')->assertCreated()->json('data.id');
        $this->putJson("/api/biodata/$id/nama", ['nama_lengkap' => 'Rina Putri'])->assertOk();
        $this->putJson("/api/biodata/$id/nis", ['nis' => $nis])->assertOk();
        $this->putJson("/api/biodata/$id/jurusan", ['jurusan_id' => $this->jurusan])->assertOk();
        $this->putJson("/api/biodata/$id/tingkat", ['tingkat_id' => $this->tingkat])->assertOk();
        $this->putJson("/api/biodata/$id/kelas", ['kelas_id' => $this->kelas])->assertOk()->assertJsonPath('data.biodata_lengkap', true);

        return $id;
    }

    private function daftar(array $extra = [], string $email = 'rina@sekolah.test')
    {
        return $this->postJson('/api/register', $extra + [
            'email' => $email,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);
    }

    public function test_daftar_dengan_biodata_id_menyambungkan_biodata_dan_kuis_kelasnya_muncul(): void
    {
        $id = $this->isiBiodata();

        $res = $this->daftar(['biodata_id' => $id])->assertCreated()
            ->assertJsonPath('user.role', 'siswa')
            ->assertJsonPath('user.siswa.id', $id)
            ->assertJsonPath('user.siswa.kelas', 'X RPL 1');

        $user = User::where('email', 'rina@sekolah.test')->firstOrFail();
        $this->assertSame($user->id, Siswa::find($id)->user_id);

        $guru = $this->buatGuru();
        $quiz = Quiz::factory()->for($guru, 'creator')->create(['status' => 'published', 'start_at' => null, 'end_at' => null]);
        $q = Question::factory()->for($quiz)->create();
        QuestionOption::factory()->for($q)->create(['is_correct' => true]);
        $quiz->kelas()->sync([$this->kelas]);

        $token = $res->json('token');
        $this->withToken($token)->getJson('/api/siswa/quizzes')->assertOk()->assertJsonPath('quizzes.0.id', $quiz->id);
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('user.siswa.kelas.nama', 'X RPL 1');
    }

    public function test_biodata_yang_sudah_punya_akun_tidak_bisa_diambil_atau_diubah_lewat_onboarding(): void
    {
        $id = $this->isiBiodata();
        $token = $this->daftar(['biodata_id' => $id])->json('token');
        $this->app['auth']->forgetGuards();

        $this->getJson("/api/biodata/$id")->assertForbidden();
        $this->putJson("/api/biodata/$id/nis", ['nis' => '9999999999'])->assertForbidden();
        $this->daftar(['biodata_id' => $id], 'pencuri@sekolah.test')->assertStatus(422)->assertJsonValidationErrors('biodata_id');
        $this->assertDatabaseMissing('users', ['email' => 'pencuri@sekolah.test']);

        $lain = $this->buatUser();
        Sanctum::actingAs($lain);
        $this->getJson("/api/biodata/$id")->assertForbidden();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson("/api/biodata/$id")->assertOk()->assertJsonPath('data.nis', '1234567890');
        $this->withToken($token)->putJson("/api/biodata/$id/nama", ['nama_lengkap' => 'Rina P.'])->assertForbidden();
        $this->assertSame('Rina Putri', Siswa::find($id)->nama_lengkap);
    }

    public function test_akun_siswa_tanpa_biodata_bisa_hubungkan_belakangan(): void
    {
        $user = $this->buatUser(['role' => 'siswa']);
        $id = $this->isiBiodata();
        $id2 = $this->isiBiodata('5555555555');

        $this->postJson("/api/biodata/$id/hubungkan")->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($user);
        $this->postJson("/api/biodata/$id/hubungkan")->assertOk()->assertJsonPath('data.kelas.nama', 'X RPL 1');
        $this->postJson("/api/biodata/$id/hubungkan")->assertOk(); // diulang aman
        $this->postJson("/api/biodata/$id2/hubungkan")->assertStatus(422)->assertJsonValidationErrors('siswa_id');

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->buatGuru());
        $this->postJson("/api/biodata/$id2/hubungkan")->assertForbidden();
    }

    public function test_biodata_id_tidak_ada_atau_kosong_ditolak(): void
    {
        $this->daftar(['biodata_id' => 999999])->assertStatus(422)->assertJsonValidationErrors('biodata_id');
        $this->daftar()->assertStatus(422)->assertJsonValidationErrors('biodata_id');
        $this->assertDatabaseMissing('users', ['email' => 'rina@sekolah.test']);
    }
}
