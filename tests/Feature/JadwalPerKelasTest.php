<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuatPengguna;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class JadwalPerKelasTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;
    use SiswaBerkelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array{0: Quiz, 1: Kelas, 2: Kelas, 3: User, 4: User, 5: User} */
    private function siapkan(): array
    {
        $guru = $this->buatGuru(['status' => 'active']);
        $siswaA = $this->siswaBerkelas();
        $kelasA = Kelas::findOrFail(Quiz::kelasIdSiswa($siswaA));

        $asal = DB::table('kelas')->find($kelasA->id);
        $kelasB = Kelas::findOrFail(DB::table('kelas')->insertGetId([
            'jurusan_id' => $asal->jurusan_id, 'tingkat_id' => $asal->tingkat_id, 'nomor' => 2, 'nama' => 'X Uji 2',
            'created_at' => now(), 'updated_at' => now(),
        ]));
        $siswaB = $this->siswaBerkelas();
        DB::table('siswa')->where('user_id', $siswaB->id)->update(['kelas_id' => $kelasB->id]);

        $quiz = Quiz::factory()->for($guru, 'creator')->create([
            'status' => 'published', 'start_at' => null, 'end_at' => null, 'duration_minutes' => 30,
        ]);
        $quiz->kelas()->sync([$kelasA->id, $kelasB->id]);
        $soal = Question::factory()->for($quiz)->create(['points' => 1]);
        QuestionOption::factory()->for($soal)->create(['option_text' => '2', 'is_correct' => true, 'sort_order' => 0]);
        QuestionOption::factory()->for($soal)->create(['option_text' => '3', 'is_correct' => false, 'sort_order' => 1]);

        return [$quiz, $kelasA, $kelasB, $siswaA, $siswaB, $guru];
    }

    public function test_tanpa_jadwal_kelas_semua_kelas_ikut_jadwal_umum(): void
    {
        [$quiz, , , $siswaA, $siswaB] = $this->siapkan();

        foreach ([$siswaA, $siswaB] as $siswa) {
            Sanctum::actingAs($siswa);
            $this->getJson('/api/siswa/quizzes')->assertOk()->assertJsonCount(1, 'quizzes');
        }
    }

    public function test_kelas_beda_hari_hanya_bisa_mengerjakan_di_jadwalnya(): void
    {
        Carbon::setTestNow('2026-12-14 08:30:00');
        [$quiz, $kelasA, $kelasB, $siswaA, $siswaB] = $this->siapkan();

        $quiz->kelas()->updateExistingPivot($kelasA->id, ['start_at' => '2026-12-14 08:00:00', 'end_at' => '2026-12-14 10:00:00']);
        $quiz->kelas()->updateExistingPivot($kelasB->id, ['start_at' => '2026-12-16 08:00:00', 'end_at' => '2026-12-16 10:00:00']);

        Sanctum::actingAs($siswaA);
        $this->getJson('/api/siswa/quizzes')->assertOk()
            ->assertJsonCount(1, 'quizzes')
            ->assertJsonPath('quizzes.0.start_at', '2026-12-14 08:00:00')
            ->assertJsonPath('quizzes.0.end_at', '2026-12-14 10:00:00');
        $this->getJson("/api/siswa/quizzes/{$quiz->id}")->assertOk();
        $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->assertSuccessful();

        Sanctum::actingAs($siswaB);
        $this->getJson('/api/siswa/quizzes')->assertOk()->assertJsonCount(0, 'quizzes');
        $this->getJson("/api/siswa/quizzes/{$quiz->id}")->assertNotFound();
        $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->assertNotFound();

        Carbon::setTestNow('2026-12-16 09:00:00');
        $this->getJson('/api/siswa/quizzes')->assertOk()->assertJsonCount(1, 'quizzes')
            ->assertJsonPath('quizzes.0.start_at', '2026-12-16 08:00:00');
        $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->assertSuccessful();

        Carbon::setTestNow();
    }

    public function test_jadwal_umum_tetap_berlaku_untuk_kelas_tanpa_jadwal_khusus(): void
    {
        Carbon::setTestNow('2026-12-14 08:30:00');
        [$quiz, $kelasA, , $siswaA, $siswaB] = $this->siapkan();

        $quiz->update(['start_at' => '2026-12-01 08:00:00', 'end_at' => '2026-12-01 10:00:00']);
        $quiz->kelas()->updateExistingPivot($kelasA->id, ['start_at' => '2026-12-14 08:00:00', 'end_at' => '2026-12-14 10:00:00']);

        Sanctum::actingAs($siswaA);
        $this->getJson('/api/siswa/quizzes')->assertOk()->assertJsonCount(1, 'quizzes');

        Sanctum::actingAs($siswaB);
        $this->getJson('/api/siswa/quizzes')->assertOk()->assertJsonCount(0, 'quizzes');

        Carbon::setTestNow();
    }

    public function test_guru_mengatur_jadwal_per_kelas_dari_pengaturan_ujian(): void
    {
        [$quiz, $kelasA, $kelasB, , , $guru] = $this->siapkan();
        $this->actingAs($guru, 'web');

        $this->get("/guru/kuis/{$quiz->id}/pengaturan")->assertOk()
            ->assertSee('Jadwal per Kelas')->assertSee($kelasB->nama)->assertSee('Ikut jadwal umum');

        $dasar = ['passing_score' => 70, 'max_violations' => 3, 'mode_kode' => 'tanpa'];

        $this->put("/guru/kuis/{$quiz->id}/pengaturan", $dasar + ['jadwal_kelas' => [
            $kelasB->id => ['start_at' => '2026-12-16T10:00', 'end_at' => '2026-12-16T08:00'],
        ]])->assertSessionHasErrors("jadwal_kelas.{$kelasB->id}.end_at");

        $this->put("/guru/kuis/{$quiz->id}/pengaturan", $dasar + ['jadwal_kelas' => [
            $kelasA->id => ['start_at' => '', 'end_at' => ''],
            $kelasB->id => ['start_at' => '2026-12-16T08:00', 'end_at' => '2026-12-16T10:00'],
            999999      => ['start_at' => '2026-12-16T08:00', 'end_at' => '2026-12-16T10:00'],
        ]])->assertSessionHasNoErrors();

        $quiz->refresh()->load('kelas');
        $this->assertFalse($quiz->jadwalUntukKelas($kelasA->id)['khusus']);
        $this->assertSame('2026-12-16 08:00', $quiz->jadwalUntukKelas($kelasB->id)['start_at']->format('Y-m-d H:i'));
        $this->assertDatabaseCount('quiz_kelas', 2);

        $this->get('/guru/kuis')->assertOk()->assertSee('Jadwal per kelas');
    }
}
