<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuestionManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'prompt' => 'Berapa 2 + 2?',
            'options' => [
                ['text' => '3', 'is_correct' => false],
                ['text' => '4', 'is_correct' => true],
            ],
        ], $overrides);
    }

    public function test_guru_creates_question_with_image_and_options(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $response = $this->post("/api/quizzes/{$quiz->id}/questions", $this->payload([
            'image' => UploadedFile::fake()->image('soal.png'),
        ]));

        $response->assertCreated()
            ->assertJsonPath('message', 'Soal berhasil dibuat')
            ->assertJsonCount(2, 'question.options');

        $question = Question::firstWhere('prompt', 'Berapa 2 + 2?');
        Storage::disk('public')->assertExists($question->image_path);
        $this->assertSame(1, $question->options()->where('is_correct', true)->count());
        $this->assertStringContainsString($question->image_path, $response->json('question.image_url'));
    }

    public function test_question_without_image_is_allowed(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $this->post("/api/quizzes/{$quiz->id}/questions", $this->payload())
            ->assertCreated()
            ->assertJsonPath('question.image_url', null);

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'image_path' => null,
        ]);
    }

    public function test_no_correct_option_is_rejected(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $this->postJson("/api/quizzes/{$quiz->id}/questions", $this->payload([
            'options' => [
                ['text' => '3', 'is_correct' => false],
                ['text' => '4', 'is_correct' => false],
            ],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('options')
            ->assertJsonPath('errors.options.0', 'Harus ada tepat satu jawaban benar.');
    }

    public function test_more_than_one_correct_option_is_rejected(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $this->postJson("/api/quizzes/{$quiz->id}/questions", $this->payload([
            'options' => [
                ['text' => '3', 'is_correct' => true],
                ['text' => '4', 'is_correct' => true],
            ],
        ]))->assertUnprocessable()->assertJsonValidationErrors('options');
    }

    public function test_other_guru_receives_403_when_adding_question(): void
    {
        $quiz = Quiz::factory()->for(User::factory()->guru()->create(), 'creator')->create();
        Sanctum::actingAs(User::factory()->guru()->create());

        $this->postJson("/api/quizzes/{$quiz->id}/questions", $this->payload())
            ->assertForbidden();
    }

    public function test_siswa_receives_403_when_reading_questions(): void
    {
        $quiz = Quiz::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/quizzes/{$quiz->id}/questions")->assertForbidden();
    }

    public function test_update_without_new_image_keeps_existing_image(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create([
            'image_path' => Storage::disk('public')->putFile('questions', UploadedFile::fake()->image('soal.jpg')),
        ]);
        $originalPath = $question->image_path;
        Sanctum::actingAs($guru);

        $this->put("/api/quizzes/{$quiz->id}/questions/{$question->id}", [
            'prompt' => 'Soal revisi',
        ])->assertOk();

        $question->refresh();
        $this->assertSame('Soal revisi', $question->prompt);
        $this->assertSame($originalPath, $question->image_path);
        Storage::disk('public')->assertExists($originalPath);
    }

    public function test_update_with_new_image_replaces_old_image(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create([
            'image_path' => Storage::disk('public')->putFile('questions', UploadedFile::fake()->image('old.jpg')),
        ]);
        $oldPath = $question->image_path;
        Sanctum::actingAs($guru);

        $this->put("/api/quizzes/{$quiz->id}/questions/{$question->id}", [
            'image' => UploadedFile::fake()->image('new.jpg'),
        ])->assertOk();

        $question->refresh();
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($question->image_path);
    }

    public function test_deleting_question_removes_image(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create([
            'image_path' => Storage::disk('public')->putFile('questions', UploadedFile::fake()->image('soal.jpg')),
        ]);
        $path = $question->image_path;
        Sanctum::actingAs($guru);

        $this->deleteJson("/api/quizzes/{$quiz->id}/questions/{$question->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Soal berhasil dihapus');

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
    }

    public function test_publish_without_question_is_rejected(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $this->postJson("/api/quizzes/{$quiz->id}/publish")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Quiz harus punya minimal satu soal.');

        $this->assertSame('draft', $quiz->fresh()->status);
    }

    public function test_publish_with_valid_question_succeeds(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create();
        QuestionOption::factory()->for($question)->correct()->create();
        QuestionOption::factory()->for($question)->create();
        Sanctum::actingAs($guru);

        $this->postJson("/api/quizzes/{$quiz->id}/publish")
            ->assertOk()
            ->assertJsonPath('message', 'Quiz berhasil dipublish')
            ->assertJsonPath('quiz.status', 'published');

        $this->assertSame('published', $quiz->fresh()->status);
    }

    public function test_valid_csv_import_creates_questions_and_returns_201(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $csv = "soal,a,b,c,d,e,jawaban\n\"Berapa 2 + 2?\",3,4,5,6,,b\n";

        $this->post("/api/quizzes/{$quiz->id}/questions/import", [
            'file' => UploadedFile::fake()->createWithContent('soal.csv', $csv),
        ])
            ->assertCreated()
            ->assertJsonPath('message', '1 soal berhasil diimpor')
            ->assertJsonCount(4, 'questions.0.options');

        $question = Question::firstWhere('prompt', 'Berapa 2 + 2?');
        $this->assertNotNull($question);
        $this->assertSame($quiz->id, $question->quiz_id);
        $this->assertSame(1, $question->options()->where('is_correct', true)->count());
        $this->assertSame('4', $question->options()->where('is_correct', true)->firstOrFail()->option_text);
    }

    public function test_csv_import_with_unmatched_answer_returns_422_and_saves_nothing(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $csv = "soal,a,b,c,d,e,jawaban\n\"Berapa 2 + 2?\",3,4,5,6,,z\n";

        $this->post("/api/quizzes/{$quiz->id}/questions/import", [
            'file' => UploadedFile::fake()->createWithContent('soal.csv', $csv),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ada baris yang tidak valid. Tidak ada soal yang disimpan.')
            ->assertJsonPath('errors.0', 'Baris 2: jawaban "z" tidak cocok dengan pilihan yang terisi.');

        $this->assertSame(0, Question::where('quiz_id', $quiz->id)->count());
    }

    public function test_other_guru_receives_403_when_importing_questions(): void
    {
        $quiz = Quiz::factory()->for(User::factory()->guru()->create(), 'creator')->create();
        Sanctum::actingAs(User::factory()->guru()->create());

        $csv = "soal,a,b,c,d,jawaban\n\"Berapa 2 + 2?\",3,4,5,,a\n";

        $this->post("/api/quizzes/{$quiz->id}/questions/import", [
            'file' => UploadedFile::fake()->createWithContent('soal.csv', $csv),
        ])->assertForbidden();

        $this->assertSame(0, Question::where('quiz_id', $quiz->id)->count());
    }

    public function test_guest_receives_401_when_importing_questions(): void
    {
        $quiz = Quiz::factory()->create();

        $csv = "soal,a,b,c,d,jawaban\n\"Berapa 2 + 2?\",3,4,5,,a\n";

        $this->post("/api/quizzes/{$quiz->id}/questions/import", [
            'file' => UploadedFile::fake()->createWithContent('soal.csv', $csv),
        ])->assertUnauthorized();
    }

    public function test_guru_creates_question_with_image_options(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $response = $this->post("/api/quizzes/{$quiz->id}/questions", [
            'prompt' => 'Mana gambar kucing?',
            'options' => [
                ['image' => UploadedFile::fake()->image('a.png'), 'is_correct' => false],
                ['text' => 'Kucing', 'image' => UploadedFile::fake()->image('b.png'), 'is_correct' => true],
                ['text' => 'Tidak ada', 'is_correct' => false],
            ],
        ]);

        $response->assertCreated()->assertJsonCount(3, 'question.options');

        $options = Question::firstWhere('prompt', 'Mana gambar kucing?')->options()->orderBy('sort_order')->get();
        Storage::disk('public')->assertExists($options[0]->image_path);
        Storage::disk('public')->assertExists($options[1]->image_path);
        $this->assertNull($options[2]->image_path);
        $this->assertNull($options[0]->option_text);
        $this->assertStringContainsString($options[1]->image_path, $response->json('question.options.1.image_url'));
    }

    public function test_option_without_text_and_image_is_rejected(): void
    {
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Sanctum::actingAs($guru);

        $this->postJson("/api/quizzes/{$quiz->id}/questions", $this->payload([
            'options' => [
                ['text' => '', 'is_correct' => false],
                ['text' => '4', 'is_correct' => true],
            ],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('options.0.text');
    }

    public function test_update_keeps_option_image_when_id_is_sent_without_new_file(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create();
        $path = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('a.png'));
        $a = QuestionOption::factory()->for($question)->create(['option_text' => null, 'image_path' => $path, 'sort_order' => 0]);
        $b = QuestionOption::factory()->for($question)->correct()->create(['option_text' => 'B', 'sort_order' => 1]);
        Sanctum::actingAs($guru);

        $this->put("/api/quizzes/{$quiz->id}/questions/{$question->id}", [
            'prompt' => 'Soal revisi',
            'options' => [
                ['id' => $a->id, 'is_correct' => false],
                ['id' => $b->id, 'text' => 'B revisi', 'is_correct' => true],
            ],
        ])->assertOk();

        $this->assertSame($path, $a->fresh()->image_path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame('B revisi', $b->fresh()->option_text);
        $this->assertSame(2, $question->options()->count());
    }

    public function test_update_replaces_and_removes_option_images(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create();
        $oldA = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('a.png'));
        $oldB = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('b.png'));
        $a = QuestionOption::factory()->for($question)->create(['option_text' => 'A', 'image_path' => $oldA, 'sort_order' => 0]);
        $b = QuestionOption::factory()->for($question)->correct()->create(['option_text' => 'B', 'image_path' => $oldB, 'sort_order' => 1]);
        Sanctum::actingAs($guru);

        $this->put("/api/quizzes/{$quiz->id}/questions/{$question->id}", [
            'options' => [
                ['id' => $a->id, 'image' => UploadedFile::fake()->image('baru.png'), 'is_correct' => false],
                ['id' => $b->id, 'remove_image' => true, 'is_correct' => true],
            ],
        ])->assertOk();

        $a->refresh();
        $b->refresh();
        $this->assertNotSame($oldA, $a->image_path);
        Storage::disk('public')->assertMissing($oldA);
        Storage::disk('public')->assertExists($a->image_path);
        $this->assertNull($b->image_path);
        Storage::disk('public')->assertMissing($oldB);
    }

    public function test_update_rejects_option_left_empty_after_removing_its_only_image(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create();
        $path = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('a.png'));
        $a = QuestionOption::factory()->for($question)->create(['option_text' => null, 'image_path' => $path]);
        $b = QuestionOption::factory()->for($question)->correct()->create(['option_text' => 'B']);
        Sanctum::actingAs($guru);

        $this->putJson("/api/quizzes/{$quiz->id}/questions/{$question->id}", [
            'options' => [
                ['id' => $a->id, 'remove_image' => true, 'is_correct' => false],
                ['id' => $b->id, 'is_correct' => true],
            ],
        ])->assertUnprocessable();

        Storage::disk('public')->assertExists($path);
    }

    public function test_update_removes_omitted_options_and_their_images_and_rejects_foreign_ids(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create();
        $path = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('a.png'));
        $a = QuestionOption::factory()->for($question)->create(['option_text' => 'A', 'image_path' => $path]);
        $b = QuestionOption::factory()->for($question)->correct()->create(['option_text' => 'B']);
        $foreign = QuestionOption::factory()->create(['option_text' => 'X']);
        Sanctum::actingAs($guru);
        $url = "/api/quizzes/{$quiz->id}/questions/{$question->id}";

        $this->putJson($url, [
            'options' => [
                ['id' => $b->id, 'is_correct' => true],
                ['id' => $foreign->id, 'is_correct' => false],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('options.1.id');

        $this->putJson($url, [
            'options' => [
                ['id' => $b->id, 'is_correct' => true],
                ['text' => 'C baru', 'is_correct' => false],
            ],
        ])->assertOk();

        $this->assertDatabaseMissing('question_options', ['id' => $a->id]);
        Storage::disk('public')->assertMissing($path);
        $this->assertSame(['B', 'C baru'], $question->options()->orderBy('sort_order')->pluck('option_text')->all());
    }

    public function test_deleting_question_and_quiz_removes_option_images(): void
    {
        Storage::fake('public');
        $guru = User::factory()->guru()->create();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $q1 = Question::factory()->for($quiz)->create();
        $q2 = Question::factory()->for($quiz)->create();
        $p1 = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('a.png'));
        $p2 = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('b.png'));
        QuestionOption::factory()->for($q1)->create(['image_path' => $p1]);
        QuestionOption::factory()->for($q2)->create(['image_path' => $p2]);
        Sanctum::actingAs($guru);

        $this->deleteJson("/api/quizzes/{$quiz->id}/questions/{$q1->id}")->assertOk();
        Storage::disk('public')->assertMissing($p1);
        Storage::disk('public')->assertExists($p2);

        $this->deleteJson("/api/quizzes/{$quiz->id}")->assertOk();
        Storage::disk('public')->assertMissing($p2);
    }
}
