<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class SiswaMapelTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SiswaBerkelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
    }

    private function kuis(User $guru, string $mapel, array $attr = []): Quiz
    {
        /** @var Quiz $quiz */
        $quiz = Quiz::factory()->for($guru, 'creator')->create($attr + [
            'subject' => $mapel, 'status' => 'published', 'start_at' => null, 'end_at' => null, 'passing_score' => 70,
        ]);
        $q = Question::factory()->for($quiz)->create();
        QuestionOption::factory()->for($q)->create(['is_correct' => true]);
        QuestionOption::factory()->for($q)->create(['is_correct' => false]);

        return $quiz;
    }

    public function test_nama_guru_dan_filter_mapel_di_daftar_kuis(): void
    {
        /** @var User $guru */
        $guru = User::factory()->guru()->create(['name' => 'Bu Margareta']);
        $mtk = $this->kuis($guru, 'Matematika');
        $this->kuis($guru, 'Bahasa Inggris');

        Sanctum::actingAs($this->siswaBerkelas());
        $semua = $this->getJson('/api/siswa/quizzes')->assertOk()->json('quizzes');
        $this->assertCount(2, $semua);
        $this->assertSame('Bu Margareta', $semua[0]['nama_guru']);
        $this->assertEqualsCanonicalizing(['id', 'name', 'foto_url'], array_keys($semua[0]['creator']));

        $this->getJson('/api/siswa/quizzes?mapel=matematika')->assertOk()
            ->assertJsonCount(1, 'quizzes')->assertJsonPath('quizzes.0.id', $mtk->id);
        $this->getJson("/api/siswa/quizzes/{$mtk->id}")->assertOk()->assertJsonPath('quiz.nama_guru', 'Bu Margareta');
    }

    public function test_ringkasan_per_mapel_untuk_banner(): void
    {
        Storage::fake('public');
        Subject::factory()->create(['name' => 'Matematika', 'image_path' => 'subjects/mtk.jpg']);

        /** @var User $guru */
        $guru = User::factory()->guru()->create();
        $m1 = $this->kuis($guru, 'Matematika');
        $m2 = $this->kuis($guru, 'Matematika');
        $this->kuis($guru, 'Matematika');
        $this->kuis($guru, 'Matematika');
        $this->kuis($guru, 'Bahasa Indonesia');
        $this->kuis($guru, 'Bahasa Inggris', ['status' => 'draft']);          // belum terbit: tidak dihitung
        $this->kuis($guru, 'Matematika')->kelas()->detach();                   // bukan untuk kelasnya

        $siswa = $this->siswaBerkelas();
        $m1->attempts()->create(['user_id' => $siswa->id, 'started_at' => now(), 'submitted_at' => now(), 'total_questions' => 1, 'score' => 100, 'is_passed' => true]);
        $m2->attempts()->create(['user_id' => $siswa->id, 'started_at' => now(), 'submitted_at' => now(), 'total_questions' => 1, 'score' => 0, 'is_passed' => false]);
        $m2->attempts()->create(['user_id' => $siswa->id, 'started_at' => now(), 'total_questions' => 1]);

        Sanctum::actingAs($siswa);
        $mapel = $this->getJson('/api/siswa/mapel')->assertOk()->json('mapel');

        $this->assertSame(['Bahasa Indonesia', 'Matematika'], array_column($mapel, 'nama'));
        $mtk = $mapel[1];
        $this->assertSame(4, $mtk['jumlah_kuis']);
        $this->assertSame(2, $mtk['jumlah_dikerjakan']);
        $this->assertSame(1, $mtk['jumlah_lulus']);
        $this->assertSame(50, $mtk['progres_persen']);
        $this->assertSame('X Uji 1', $mtk['kelas']['nama']);
        $this->assertSame(Storage::url('subjects/mtk.jpg'), $mtk['gambar_url']);
        $this->assertSame(0, $mapel[0]['progres_persen']);
        $this->assertNull($mapel[0]['gambar_url']);

        Sanctum::actingAs(User::factory()->create(['role' => 'siswa']));
        $this->getJson('/api/siswa/mapel')->assertOk()->assertExactJson(['mapel' => []]);
    }
}
