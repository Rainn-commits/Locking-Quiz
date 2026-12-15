<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use App\Services\QuestionCsvParser;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuatPengguna;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class PoinSoalTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SiswaBerkelas;
    use BuatPengguna;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
    }

    private function soal(Quiz $quiz, int $poin): Question
    {
        $q = Question::factory()->for($quiz)->create(['points' => $poin]);
        QuestionOption::factory()->for($q)->create(['option_text' => 'Benar', 'is_correct' => true, 'sort_order' => 0]);
        QuestionOption::factory()->for($q)->create(['option_text' => 'Salah', 'is_correct' => false, 'sort_order' => 1]);

        return $q->load('options');
    }

    public function test_nilai_dihitung_dari_poin_dan_tetap_skala_100(): void
    {
        $guru = $this->buatGuru();
        $quiz = Quiz::factory()->for($guru, 'creator')->create(['status' => 'published', 'start_at' => null, 'end_at' => null, 'passing_score' => 70]);
        $mudah = $this->soal($quiz, 1);
        $sedang = $this->soal($quiz, 3);
        $sulit = $this->soal($quiz, 6);

        Sanctum::actingAs($this->siswaBerkelas());
        $id = $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->assertSuccessful()->json('attempt.id');

        $poin = collect($this->getJson("/api/siswa/attempts/$id")->json('questions'))->pluck('points', 'id');
        $this->assertSame([$mudah->id => 1, $sedang->id => 3, $sulit->id => 6], $poin->sortKeys()->all());

        foreach ([$sulit, $sedang] as $q) {
            $this->postJson("/api/siswa/attempts/$id/answers", ['question_id' => $q->id, 'question_option_id' => $q->options[0]->id])->assertOk();
        }
        $this->postJson("/api/siswa/attempts/$id/answers", ['question_id' => $mudah->id, 'question_option_id' => $mudah->options[1]->id])->assertOk();

        $this->postJson("/api/siswa/attempts/$id/submit")->assertOk()
            ->assertJsonPath('result.score', 90)
            ->assertJsonPath('result.is_passed', true)
            ->assertJsonPath('result.correct_answers', 2)
            ->assertJsonPath('result.points_earned', 9)
            ->assertJsonPath('result.points_total', 10);

        $sulit->update(['points' => 1]);
        $this->getJson("/api/siswa/attempts/$id/result")->assertOk()->assertJsonPath('result.score', 90)->assertJsonPath('result.points_total', 10);
    }

    public function test_guru_mengatur_poin_lewat_form_web(): void
    {
        $guru = $this->buatGuru(['status' => 'active']);
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $this->actingAs($guru);

        $this->get(route('guru.soal.create', $quiz))->assertOk()->assertSee('name="points"', false);

        $isi = ['prompt' => 'Soal berbobot', 'options' => [['text' => 'A'], ['text' => 'B']], 'correct' => 0];
        $this->post(route('guru.soal.store', $quiz), $isi + ['points' => 0])->assertSessionHasErrors('points');
        $this->post(route('guru.soal.store', $quiz), $isi + ['points' => 5])->assertRedirect();
        $soal = $quiz->questions()->firstOrFail();
        $this->assertSame(5, $soal->points);

        $this->put(route('guru.soal.update', [$quiz, $soal]), $isi + ['points' => 8])->assertRedirect();
        $this->assertSame(8, $soal->fresh()->points);
        $this->put(route('guru.soal.update', [$quiz, $soal]), $isi)->assertRedirect(); // tanpa poin: tetap
        $this->assertSame(8, $soal->fresh()->points);

        $this->get(route('guru.kuis.show', $quiz))->assertOk()->assertSee('8 poin')->assertSee('Total 8 poin');
    }

    public function test_impor_csv_dengan_kolom_poin(): void
    {
        $parser = new QuestionCsvParser();
        $hasil = $parser->parseString("soal,a,b,jawaban,poin\nSatu,x,y,A,3\nDua,x,y,B,\n");
        $this->assertSame([3, 1], array_column($hasil['questions'], 'points'));

        $salah = $parser->parseString("soal,a,b,jawaban,poin\nSatu,x,y,A,0\nDua,x,y,B,abc\n");
        $this->assertCount(2, $salah['errors']);
        $this->assertStringContainsString('Soal no. 1: poin', $salah['errors'][0]);

        $tanpaKolom = $parser->parseString("soal,a,b,jawaban\nSatu,x,y,A\n");
        $this->assertSame(1, $tanpaKolom['questions'][0]['points']);

        $guru = $this->buatGuru(['status' => 'active']);
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $csv = UploadedFile::fake()->createWithContent('soal.csv', "soal,a,b,jawaban,poin\nSatu,x,y,A,4\nDua,x,y,B,2\n");
        $this->actingAs($guru)->post(route('guru.kuis.import.store', $quiz), ['file' => $csv])->assertRedirect();
        $this->assertSame([4, 2], $quiz->questions()->orderBy('sort_order')->pluck('points')->all());

        $this->get(route('guru.kuis.template'))->assertOk();
        $this->assertStringContainsString('Jawaban Benar', $this->get(route('guru.kuis.template'))->getContent());
    }

    public function test_api_guru_bisa_mengatur_poin(): void
    {
        $guru = $this->buatGuru();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $id = $this->postJson("/api/quizzes/{$quiz->id}/questions", [
            'prompt' => 'API', 'points' => 7,
            'options' => [['text' => 'A', 'is_correct' => true], ['text' => 'B', 'is_correct' => false]],
        ])->assertCreated()->assertJsonPath('question.points', 7)->json('question.id');

        $this->putJson("/api/quizzes/{$quiz->id}/questions/$id", ['points' => 101])->assertStatus(422);
        $this->putJson("/api/quizzes/{$quiz->id}/questions/$id", ['points' => 2])->assertOk();
        $this->assertSame(2, Question::find($id)->points);
    }
}
