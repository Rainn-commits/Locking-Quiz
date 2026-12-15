<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuatPengguna;
use Tests\Concerns\DiskPublik;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class MapelDanBukaKunciTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;
    use DiskPublik;
    use SiswaBerkelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
    }

    public function test_guru_mengelola_mapel_dan_gambar_banner(): void
    {
        Storage::fake('public');
        $guru = $this->buatGuru(['status' => 'active']);
        $this->actingAs($guru);

        $this->get('/guru/mapel')->assertOk()->assertSee('Mata Pelajaran');
        $this->post('/guru/mapel', ['name' => '  Kimia  ', 'image' => UploadedFile::fake()->image('kimia.jpg', 1200, 525)])
            ->assertRedirect('/guru/mapel');
        $kimia = Subject::where('name', 'Kimia')->firstOrFail();
        $this->diskPublik()->assertExists($kimia->image_path);
        $this->post('/guru/mapel', ['name' => 'Kimia'])->assertSessionHasErrors('name');
        $this->post('/guru/mapel', ['name' => 'Fisika', 'image' => UploadedFile::fake()->create('x.pdf', 10)])->assertSessionHasErrors('image');

        $quiz = Quiz::factory()->for($guru, 'creator')->create(['subject' => 'Kimia']);
        $lama = $kimia->image_path;
        $this->put("/guru/mapel/{$kimia->id}", ['name' => 'Kimia Dasar', 'image' => UploadedFile::fake()->image('baru.png')])
            ->assertRedirect('/guru/mapel');
        $this->assertSame('Kimia Dasar', $quiz->fresh()->subject);
        $this->diskPublik()->assertMissing($lama);
        $this->assertNotNull($quiz->fresh()->subject_image_url);

        $this->delete("/guru/mapel/{$kimia->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('subjects', ['id' => $kimia->id]);
        $quiz->delete();
        $gambar = $kimia->fresh()->image_path;
        $this->delete("/guru/mapel/{$kimia->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('subjects', ['id' => $kimia->id]);
        $this->diskPublik()->assertMissing($gambar);

        $admin = $this->buatUser(['role' => 'admin', 'status' => 'active']);
        $this->app['auth']->forgetGuards();
        $this->actingAs($admin)->get('/guru/mapel')->assertRedirect();
        $this->actingAs($admin)->get('/admin/mapel')->assertNotFound();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('Mata Pelajaran');
    }

    public function test_pilihan_mapel_di_form_kuis_mengikuti_daftar_mapel(): void
    {
        Subject::create(['name' => 'Sejarah']);
        Subject::create(['name' => 'Matematika']);
        $guru = $this->buatGuru(['status' => 'active']);
        $this->actingAs($guru);

        $this->get('/guru/kuis/buat')->assertOk()->assertSee('<option value="Sejarah"', false)
            ->assertDontSee('<option value="Bahasa Inggris"', false);
        $this->post('/guru/kuis', ['title' => 'UH', 'subject' => 'Bahasa Inggris', 'kelas_ids' => [$this->kelasUji]])
            ->assertSessionHasErrors('subject');
        $this->post('/guru/kuis', ['title' => 'UH', 'subject' => 'Sejarah', 'kelas_ids' => [$this->kelasUji]])
            ->assertSessionHasNoErrors();
    }

    public function test_guru_membuka_kunci_siswa_dan_toleransi_pelanggaran_dimulai_ulang(): void
    {
        $guru = $this->buatGuru(['status' => 'active']);
        $quiz = Quiz::factory()->for($guru, 'creator')->create(['status' => 'published', 'start_at' => null, 'end_at' => null, 'max_violations' => 2]);
        $q = Question::factory()->for($quiz)->create();
        QuestionOption::factory()->for($q)->create(['is_correct' => true]);

        $siswa = $this->siswaBerkelas(['name' => 'Bima']);
        Sanctum::actingAs($siswa);
        $aid = $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->json('attempt.id');
        $this->postJson("/api/siswa/attempts/$aid/violations", ['jenis' => 'keluar_aplikasi'])->assertOk();
        $this->postJson("/api/siswa/attempts/$aid/violations", ['jenis' => 'keluar_aplikasi'])->assertStatus(423);
        $this->assertTrue($siswa->fresh()->is_banned);
        $this->app['auth']->forgetGuards();

        $lain = $this->buatGuru(['status' => 'active']);
        $this->actingAs($lain, 'web')->post(route('guru.kuis.hasil.buka-kunci', [$quiz, $siswa]))->assertForbidden();
        $bukanPeserta = $this->siswaBerkelas();
        $bukanPeserta->ban();
        $this->actingAs($guru, 'web')->post(route('guru.kuis.hasil.buka-kunci', [$quiz, $bukanPeserta]))->assertNotFound();

        $this->actingAs($guru, 'web')->get(route('guru.kuis.hasil', $quiz))->assertOk()->assertSee('Buka kunci');
        $this->getJson(route('guru.kuis.hasil.pantau', $quiz))->assertJsonPath('mengerjakan.0.buka_kunci_url', route('guru.kuis.hasil.buka-kunci', [$quiz, $siswa]));

        $this->from(route('guru.kuis.hasil', $quiz))->post(route('guru.kuis.hasil.buka-kunci', [$quiz, $siswa]))
            ->assertRedirect(route('guru.kuis.hasil', $quiz))->assertSessionHas('success');
        $this->assertFalse($siswa->fresh()->is_banned);
        $this->app['auth']->forgetGuards();

        Sanctum::actingAs($siswa->fresh());
        $this->postJson("/api/siswa/attempts/$aid/violations", ['jenis' => 'screenshot'])->assertOk()->assertJsonPath('sisa_toleransi', 1);
        $this->postJson("/api/siswa/attempts/$aid/violations", ['jenis' => 'screenshot'])->assertStatus(423);
    }
}
