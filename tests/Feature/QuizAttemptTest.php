<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class QuizAttemptTest extends TestCase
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
    private function quizWithQuestions(int $count = 2, array $overrides = []): Quiz
    {
        $quiz = Quiz::factory()->create(array_merge([
            'status' => 'published',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'duration_minutes' => 30,
            'passing_score' => 70,
        ], $overrides));

        for ($i = 0; $i < $count; $i++) {
            $question = Question::factory()->for($quiz)->create(['sort_order' => $i]);
            QuestionOption::factory()->for($question)->create([
                'option_text' => 'Salah',
                'is_correct' => false,
                'sort_order' => 0,
            ]);
            QuestionOption::factory()->for($question)->correct()->create([
                'option_text' => 'Benar',
                'sort_order' => 1,
            ]);
        }

        return $quiz;
    }

    private function startAttempt(User $siswa, Quiz $quiz): int
    {
        Sanctum::actingAs($siswa);

        return $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")
            ->assertCreated()
            ->json('attempt.id');
    }

    public function test_siswa_starts_attempt_with_question_snapshot(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(3);

        $this->startAttempt($siswa, $quiz);

        $this->assertDatabaseHas('quiz_attempts', [
            'quiz_id' => $quiz->id,
            'user_id' => $siswa->id,
            'total_questions' => 3,
            'submitted_at' => null,
        ]);
    }

    public function test_starting_twice_reuses_active_attempt(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions();
        $first = $this->startAttempt($siswa, $quiz);

        $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")
            ->assertOk()
            ->assertJsonPath('attempt.id', $first);

        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_draft_quiz_cannot_be_started(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(1, ['status' => 'draft']);
        Sanctum::actingAs($siswa);

        $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->assertNotFound();
        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_attempt_questions_do_not_leak_correct_answer(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions();
        $attemptId = $this->startAttempt($siswa, $quiz);

        $response = $this->getJson("/api/siswa/attempts/{$attemptId}")
            ->assertOk()
            ->assertJsonCount(2, 'questions');

        $this->assertStringNotContainsString('is_correct', $response->getContent());
        $this->assertNotNull($response->json('remaining_seconds'));
    }

    public function test_all_correct_answers_pass_the_quiz(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(2, ['passing_score' => 50]);
        $attemptId = $this->startAttempt($siswa, $quiz);

        foreach ($quiz->questions()->get() as $question) {
            $correct = $question->options()->where('is_correct', true)->firstOrFail();

            $this->postJson("/api/siswa/attempts/{$attemptId}/answers", [
                'question_id' => $question->id,
                'question_option_id' => $correct->id,
            ])->assertOk();
        }

        $this->postJson("/api/siswa/attempts/{$attemptId}/submit")
            ->assertOk()
            ->assertJsonPath('result.score', 100)
            ->assertJsonPath('result.correct_answers', 2)
            ->assertJsonPath('result.total_questions', 2)
            ->assertJsonPath('result.passing_score', 50)
            ->assertJsonPath('result.is_passed', true);
    }

    public function test_unanswered_and_wrong_answers_score_zero(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(2);
        $attemptId = $this->startAttempt($siswa, $quiz);

        $question = $quiz->questions()->firstOrFail();
        $wrong = $question->options()->where('is_correct', false)->firstOrFail();

        $this->postJson("/api/siswa/attempts/{$attemptId}/answers", [
            'question_id' => $question->id,
            'question_option_id' => $wrong->id,
        ])->assertOk();

        $this->postJson("/api/siswa/attempts/{$attemptId}/submit")
            ->assertOk()
            ->assertJsonPath('result.score', 0)
            ->assertJsonPath('result.correct_answers', 0)
            ->assertJsonPath('result.is_passed', false);
    }

    public function test_submit_is_idempotent(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(1, ['passing_score' => 70]);
        $attemptId = $this->startAttempt($siswa, $quiz);

        $question = $quiz->questions()->firstOrFail();
        $correct = $question->options()->where('is_correct', true)->firstOrFail();
        $this->postJson("/api/siswa/attempts/{$attemptId}/answers", [
            'question_id' => $question->id,
            'question_option_id' => $correct->id,
        ])->assertOk();

        $first = $this->postJson("/api/siswa/attempts/{$attemptId}/submit")
            ->assertOk()
            ->json('result');
        $second = $this->postJson("/api/siswa/attempts/{$attemptId}/submit")
            ->assertOk()
            ->json('result');

        $this->assertSame($first['submitted_at'], $second['submitted_at']);
        $this->assertSame($first['score'], $second['score']);
        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_other_siswa_cannot_open_attempt(): void
    {
        $pemilik = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(1);
        $attemptId = $this->startAttempt($pemilik, $quiz);

        Sanctum::actingAs($this->siswaBerkelas());

        $this->getJson("/api/siswa/attempts/{$attemptId}")->assertNotFound();
    }

    public function test_answer_with_option_from_other_question_is_rejected(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(1);
        $otherQuiz = $this->quizWithQuestions(1);
        $foreignOption = $otherQuiz->questions()->firstOrFail()->options()->firstOrFail();
        $question = $quiz->questions()->firstOrFail();
        $attemptId = $this->startAttempt($siswa, $quiz);

        $this->postJson("/api/siswa/attempts/{$attemptId}/answers", [
            'question_id' => $question->id,
            'question_option_id' => $foreignOption->id,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Opsi tidak cocok dengan soal.');
    }

    public function test_expired_attempt_is_finalized_automatically(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(1, ['duration_minutes' => 30]);
        $attempt = $siswa->attempts()->create([
            'quiz_id' => $quiz->id,
            'started_at' => now()->subMinutes(45),
            'total_questions' => 1,
        ]);
        Sanctum::actingAs($siswa);

        $this->getJson("/api/siswa/attempts/{$attempt->id}/result")
            ->assertOk()
            ->assertJsonPath('result.score', 0)
            ->assertJsonPath('result.is_passed', false);

        $this->assertNotNull($attempt->fresh()->submitted_at);
    }

    public function test_answer_after_submit_is_rejected(): void
    {
        $siswa = $this->siswaBerkelas();
        $quiz = $this->quizWithQuestions(1);
        $attemptId = $this->startAttempt($siswa, $quiz);
        $this->postJson("/api/siswa/attempts/{$attemptId}/submit")->assertOk();

        $question = $quiz->questions()->firstOrFail();
        $option = $question->options()->firstOrFail();

        $this->postJson("/api/siswa/attempts/{$attemptId}/answers", [
            'question_id' => $question->id,
            'question_option_id' => $option->id,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Attempt sudah dikumpulkan.');
    }
}
