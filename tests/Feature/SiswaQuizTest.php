<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class SiswaQuizTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SiswaBerkelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function publishedQuiz(array $overrides = []): Quiz
    {
        return Quiz::factory()->create(array_merge([
            'status' => 'published',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'passing_score' => 70,
        ], $overrides));
    }

    public function test_siswa_only_sees_available_published_quizzes(): void
    {
        $siswa = $this->siswaBerkelas();
        $tersedia = $this->publishedQuiz();
        $draft = Quiz::factory()->create(['status' => 'draft']);
        $belumMulai = $this->publishedQuiz(['start_at' => now()->addDay()]);
        $sudahLewat = $this->publishedQuiz([
            'start_at' => now()->subDays(2),
            'end_at' => now()->subDay(),
        ]);
        Sanctum::actingAs($siswa);

        $response = $this->getJson('/api/siswa/quizzes')->assertOk();
        $ids = collect($response->json('quizzes'))->pluck('id')->all();

        $this->assertContains($tersedia->id, $ids);
        $this->assertNotContains($draft->id, $ids);
        $this->assertNotContains($belumMulai->id, $ids);
        $this->assertNotContains($sudahLewat->id, $ids);
    }

    public function test_index_includes_question_count_and_passing_score(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->publishedQuiz(['passing_score' => 75]);
        Question::factory()->count(3)->for($quiz)->create();
        Sanctum::actingAs($siswa);

        $this->getJson('/api/siswa/quizzes')
            ->assertOk()
            ->assertJsonPath('quizzes.0.questions_count', 3)
            ->assertJsonPath('quizzes.0.passing_score', 75);
    }

    public function test_show_returns_published_quiz_detail(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->publishedQuiz(['passing_score' => 80, 'duration_minutes' => 45]);
        Question::factory()->count(2)->for($quiz)->create();
        Sanctum::actingAs($siswa);

        $this->getJson("/api/siswa/quizzes/{$quiz->id}")
            ->assertOk()
            ->assertJsonPath('quiz.id', $quiz->id)
            ->assertJsonPath('quiz.passing_score', 80)
            ->assertJsonPath('quiz.duration_minutes', 45)
            ->assertJsonPath('quiz.questions_count', 2)
            ->assertJsonPath('quiz.last_attempt', null);
    }

    public function test_show_draft_quiz_returns_404(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = Quiz::factory()->create(['status' => 'draft']);
        Sanctum::actingAs($siswa);

        $this->getJson("/api/siswa/quizzes/{$quiz->id}")->assertNotFound();
    }

    public function test_guru_receives_403_on_siswa_endpoint(): void
    {
        Sanctum::actingAs(User::factory()->guru()->create());

        $this->getJson('/api/siswa/quizzes')->assertForbidden();
    }

    public function test_guest_receives_401_on_siswa_endpoint(): void
    {
        $this->getJson('/api/siswa/quizzes')->assertUnauthorized();
    }
}
