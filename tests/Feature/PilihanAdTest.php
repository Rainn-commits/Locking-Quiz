<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Services\QuestionCsvParser;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuatPengguna;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class PilihanAdTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;
    use SiswaBerkelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
    }

    public function test_csv_hanya_membaca_pilihan_a_sampai_d(): void
    {
        $hasil = (new QuestionCsvParser())->parseString("soal,a,b,c,d,jawaban,poin\n2+2?,3,4,5,6,B,2\n");

        $this->assertSame([], $hasil['errors']);
        $this->assertCount(4, $hasil['questions'][0]['options']);
        $this->assertSame(2, $hasil['questions'][0]['points']);
    }

    public function test_csv_lama_dengan_pilihan_e_ditolak_dengan_pesan_jelas(): void
    {
        $hasil = (new QuestionCsvParser())->parseString("soal,a,b,c,d,e,jawaban\n2+2?,3,4,5,6,7,E\nIbukota?,Bandung,Jakarta,,,,B\n");

        $this->assertSame([], array_filter($hasil['questions'], fn () => false));
        $this->assertCount(1, $hasil['errors']);
        $this->assertStringContainsString('Soal no. 1', $hasil['errors'][0]);
        $this->assertStringContainsString('pilihan E tidak didukung', $hasil['errors'][0]);
    }

    public function test_template_csv_dan_halaman_impor_tidak_menyebut_pilihan_e(): void
    {
        $guru = $this->buatGuru(['status' => 'active']);
        $quiz = Quiz::factory()->for($guru, 'creator')->create();

        $this->actingAs($guru, 'web');
        $template = $this->get(route('guru.kuis.template'))->assertOk()->getContent();
        $this->assertStringContainsString('"Soal";"Pilihan A";"Pilihan B";"Pilihan C";"Pilihan D";"Jawaban Benar";"Poin"', $template);
        $this->assertStringNotContainsString('Pilihan E', $template);

        $this->get(route('guru.kuis.import', $quiz))->assertOk()
            ->assertSee('Pilihan A')->assertSee('A sampai D')->assertDontSee('a–e');
    }

    public function test_form_soal_manual_hanya_empat_pilihan_dan_menolak_lima(): void
    {
        $guru = $this->buatGuru(['status' => 'active']);
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $this->actingAs($guru, 'web');

        $this->get(route('guru.soal.create', $quiz))->assertOk()
            ->assertSee('maksimal 4')->assertDontSee('maksimal 5');

        $lima = [['text' => 'A'], ['text' => 'B'], ['text' => 'C'], ['text' => 'D'], ['text' => 'E']];
        $this->post(route('guru.soal.store', $quiz), ['prompt' => 'Soal?', 'options' => $lima, 'correct' => 0])
            ->assertSessionHasErrors('options');
        $this->post(route('guru.soal.store', $quiz), ['prompt' => 'Soal?', 'options' => array_slice($lima, 0, 4), 'correct' => 4])
            ->assertSessionHasErrors('correct');

        $this->post(route('guru.soal.store', $quiz), ['prompt' => 'Soal?', 'options' => array_slice($lima, 0, 4), 'correct' => 3])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, $quiz->questions()->first()->options()->count());
    }

    public function test_template_csv_bisa_langsung_diimpor_tanpa_galat(): void
    {
        $guru = $this->buatGuru(['status' => 'active']);
        $this->actingAs($guru, 'web');
        $template = $this->get(route('guru.kuis.template'))->assertOk()->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $template);

        $hasil = (new \App\Services\QuestionCsvParser())->parseString($template);
        $this->assertSame([], $hasil['errors']);
        $this->assertCount(3, $hasil['questions']);
        $this->assertCount(4, $hasil['questions'][0]['options']);
    }
}
