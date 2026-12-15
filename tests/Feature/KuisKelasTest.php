<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KuisKelasTest extends TestCase
{
    use LazilyRefreshDatabase;

    private int $kelasA;
    private int $kelasB;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Models\Subject::create(['name' => 'Matematika']);

        $jurusan = DB::table('jurusan')->insertGetId(['kode' => 'TKJ', 'nama' => 'TKJ', 'created_at' => now(), 'updated_at' => now()]);
        $tingkat = DB::table('tingkat_kelas')->where('angka', 10)->value('id')
            ?? DB::table('tingkat_kelas')->insertGetId(['angka' => 10, 'romawi' => 'X']);
        $this->kelasA = DB::table('kelas')->insertGetId(['jurusan_id' => $jurusan, 'tingkat_id' => $tingkat, 'nomor' => 1, 'nama' => 'X TKJ 1', 'created_at' => now(), 'updated_at' => now()]);
        $this->kelasB = DB::table('kelas')->insertGetId(['jurusan_id' => $jurusan, 'tingkat_id' => $tingkat, 'nomor' => 2, 'nama' => 'X TKJ 2', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function guru(): User
    {
        /** @var User $u */
        $u = User::factory()->guru()->create(['status' => 'active']);

        return $u;
    }

    private function siswa(?int $kelasId): User
    {
        /** @var User $u */
        $u = User::factory()->create(['role' => 'siswa']);
        DB::table('siswa')->insert(['user_id' => $u->id, 'nama_lengkap' => $u->name, 'kelas_id' => $kelasId, 'created_at' => now(), 'updated_at' => now()]);

        return $u;
    }

    private function kuis(User $guru, array $kelas, array $attr = []): Quiz
    {
        /** @var Quiz $quiz */
        $quiz = Quiz::factory()->for($guru, 'creator')->create($attr + ['status' => 'published', 'start_at' => null, 'end_at' => null]);
        $q = Question::factory()->for($quiz)->create();
        QuestionOption::factory()->for($q)->create(['is_correct' => true]);
        QuestionOption::factory()->for($q)->create(['is_correct' => false]);
        $quiz->kelas()->sync($kelas);

        return $quiz;
    }

    public function test_siswa_hanya_melihat_kuis_untuk_kelasnya(): void
    {
        $guru = $this->guru();
        $untukA = $this->kuis($guru, [$this->kelasA], ['title' => 'Untuk A']);
        $untukB = $this->kuis($guru, [$this->kelasB], ['title' => 'Untuk B']);
        $untukAB = $this->kuis($guru, [$this->kelasA, $this->kelasB], ['title' => 'Untuk A dan B']);
        $lama = $this->kuis($guru, [], ['title' => 'Kuis lama']);

        Sanctum::actingAs($this->siswa($this->kelasA));
        $judul = collect($this->getJson('/api/siswa/quizzes')->assertOk()->json('quizzes'))->pluck('title')->sort()->values()->all();
        $this->assertSame(['Untuk A', 'Untuk A dan B'], $judul);
        $this->assertSame('X TKJ 1', $this->getJson("/api/siswa/quizzes/{$untukA->id}")->assertOk()->json('quiz.kelas.0.nama'));

        $this->getJson("/api/siswa/quizzes/{$untukB->id}")->assertNotFound();
        $this->postJson("/api/siswa/quizzes/{$untukB->id}/attempts")->assertNotFound();
        $this->postJson("/api/siswa/quizzes/{$untukA->id}/attempts")->assertSuccessful();
        $this->getJson("/api/siswa/quizzes/{$lama->id}")->assertNotFound();
        $this->postJson("/api/siswa/quizzes/{$lama->id}/attempts")->assertNotFound();
        $this->postJson("/api/siswa/quizzes/{$untukAB->id}/attempts")->assertSuccessful();

        Sanctum::actingAs($this->siswa(null));
        $this->assertSame([], $this->getJson('/api/siswa/quizzes')->assertOk()->json('quizzes'));
    }

    public function test_kode_akses_kuis_kelas_lain_dianggap_tidak_ada(): void
    {
        $quiz = $this->kuis($this->guru(), [$this->kelasB]);
        $quiz->forceFill(['access_code' => 'KODEB1'])->save();

        Sanctum::actingAs($this->siswa($this->kelasA));
        $this->postJson('/api/siswa/kode-akses', ['kode_akses' => 'KODEB1'])->assertNotFound();
        $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts", ['kode_akses' => 'SALAH1'])->assertNotFound();

        Sanctum::actingAs($this->siswa($this->kelasB));
        $this->postJson('/api/siswa/kode-akses', ['kode_akses' => 'kodeb1'])->assertOk()->assertJsonPath('quiz.id', $quiz->id);
        $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts", ['kode_akses' => 'KODEB1'])->assertSuccessful();
    }

    public function test_guru_memilih_kelas_dan_daftar_kuis_terfilter(): void
    {
        $guru = $this->guru();
        $this->actingAs($guru);

        $html = $this->get('/guru/kuis/buat?kelas_id=' . $this->kelasA)->assertOk()
            ->assertSee('X TKJ 1')->assertSee('X TKJ 2')->getContent();
        $this->assertMatchesRegularExpression('/value="' . $this->kelasA . '"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="' . $this->kelasB . '"[^>]*checked/', $html);

        $this->post('/guru/kuis', ['title' => 'UH Jaringan', 'subject' => 'Matematika', 'kelas_ids' => [$this->kelasA, 999999]])
            ->assertSessionHasErrors('kelas_ids.1');
        $this->post('/guru/kuis', ['title' => 'UH Jaringan', 'subject' => 'Matematika', 'kelas_ids' => [$this->kelasA]]);
        $quiz = Quiz::where('title', 'UH Jaringan')->firstOrFail();
        $this->assertSame([$this->kelasA], $quiz->kelas()->pluck('kelas.id')->all());

        $this->kuis($guru, [$this->kelasB], ['title' => 'Kuis B saja']);
        $this->kuis($guru, [], ['title' => 'Kuis tanpa kelas']);

        $this->get('/guru/kuis?kelas_id=' . $this->kelasA)->assertOk()->assertSee('UH Jaringan')
            ->assertDontSee('Kuis B saja')->assertDontSee('Kuis tanpa kelas');
        $this->get('/guru/kuis')->assertOk()->assertSee('UH Jaringan')->assertSee('Kuis B saja')
            ->assertSee('Kuis tanpa kelas')->assertSee('Belum ada kelas')->assertSee('1 kuis Anda belum punya kelas tujuan');
        $this->get(route('guru.kuis.show', $quiz))->assertOk()->assertSee('X TKJ 1');

        $html = $this->get(route('guru.kuis.edit', $quiz))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="' . $this->kelasA . '"[^>]*checked/', $html);
        $this->put(route('guru.kuis.update', $quiz), ['title' => 'UH Jaringan', 'subject' => 'Matematika', 'kelas_ids' => [$this->kelasB]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$this->kelasB], $quiz->kelas()->pluck('kelas.id')->all());

        $this->get(route('guru.kuis.hasil', $quiz))->assertOk()->assertSee('<option value="' . $this->kelasB . '"', false);
    }

    public function test_kelas_yang_masih_jadi_tujuan_kuis_tidak_bisa_dihapus(): void
    {
        $this->kuis($this->guru(), [$this->kelasA]);

        $this->assertStringContainsString('tujuan 1 kuis', Kelas::find($this->kelasA)->alasanTidakBisaDihapus());
        $this->assertNull(Kelas::find($this->kelasB)->alasanTidakBisaDihapus());
    }
}
