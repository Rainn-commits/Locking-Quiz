<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\Subject;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuatPengguna;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class MapelBaruTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;
    use SiswaBerkelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
    }

    public function test_tanpa_mapel_dropdown_kosong_dan_tidak_ada_mapel_bawaan(): void
    {
        $guru = $this->buatGuru(['status' => 'active']);

        $this->actingAs($guru, 'web')->get('/guru/kuis/buat')->assertOk()
            ->assertSee('Belum ada mata pelajaran')
            ->assertDontSee('Bahasa Inggris')->assertDontSee('Bahasa Indonesia');

        $this->post('/guru/kuis', [
            'title' => 'UH', 'subject' => 'Matematika', 'kelas_ids' => [$this->kelasUji],
        ])->assertSessionHasErrors('subject');
    }

    public function test_mapel_baru_muncul_di_guru_dan_siswa(): void
    {
        Subject::create(['name' => 'Fisika Dasar']);

        $guru = $this->buatGuru(['status' => 'active']);
        $this->actingAs($guru, 'web')->get('/guru/kuis/buat')->assertOk()
            ->assertSee('Fisika Dasar')->assertDontSee('Belum ada mata pelajaran');

        $this->post('/guru/kuis', [
            'title' => 'UH Gerak Lurus', 'subject' => 'Fisika Dasar', 'kelas_ids' => [$this->kelasUji],
        ])->assertSessionHasNoErrors();
        $quiz = Quiz::where('title', 'UH Gerak Lurus')->firstOrFail();
        $this->assertSame('Fisika Dasar', $quiz->subject);

        $this->post('/guru/kuis', [
            'title' => 'Mapel Ngawur', 'subject' => 'Tidak Ada', 'kelas_ids' => [$this->kelasUji],
        ])->assertSessionHasErrors('subject');

        $quiz->update(['status' => 'published']);
        Sanctum::actingAs($this->siswaBerkelas());
        $this->getJson('/api/siswa/mapel')->assertOk()
            ->assertJsonPath('mapel.0.nama', 'Fisika Dasar')
            ->assertJsonPath('mapel.0.jumlah_kuis', 1);
    }
}
