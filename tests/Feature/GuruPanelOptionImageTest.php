<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Gambar pada pilihan jawaban di Panel Guru (web). */
class GuruPanelOptionImageTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function guru(): User
    {
        return User::factory()->guru()->create(['status' => 'active']);
    }

    /**
     * Soal dengan pilihan A (hanya gambar, salah) dan B (teks, benar).
     *
     * @return array{0: Quiz, 1: Question, 2: QuestionOption, 3: QuestionOption, 4: string}
     */
    private function setUpQuestion(User $guru): array
    {
        Storage::fake('public');
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create();
        $path = Storage::disk('public')->putFile('question-options', UploadedFile::fake()->image('a.png'));
        $a = QuestionOption::factory()->for($question)->create(['option_text' => null, 'image_path' => $path, 'is_correct' => false, 'sort_order' => 0]);
        $b = QuestionOption::factory()->for($question)->correct()->create(['option_text' => 'B', 'sort_order' => 1]);

        return [$quiz, $question, $a, $b, $path];
    }

    /** @return array<int, array<string, mixed>> */
    private function blank(): array
    {
        return [2 => ['text' => ''], 3 => ['text' => ''], 4 => ['text' => '']];
    }

    public function test_edit_form_shows_image_inputs_and_current_option_image(): void
    {
        $guru = $this->guru();
        [$quiz, $question, , , $path] = $this->setUpQuestion($guru);

        $this->actingAs($guru)->get(route('guru.soal.edit', [$quiz, $question]))
            ->assertOk()
            ->assertSee('options[0][image]', false)
            ->assertSee('options[4][image]', false)
            ->assertSee('options[0][remove_image]', false)
            ->assertSee($path);
    }

    public function test_update_keeps_option_image_when_no_new_file_is_sent(): void
    {
        $guru = $this->guru();
        [$quiz, $question, $a, $b, $path] = $this->setUpQuestion($guru);

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), [
            'prompt' => 'Soal revisi',
            'options' => [
                0 => ['id' => $a->id, 'text' => ''],
                1 => ['id' => $b->id, 'text' => 'B revisi'],
            ] + $this->blank(),
            'correct' => 1,
        ])->assertRedirect(route('guru.kuis.show', $quiz));

        $this->assertSame($path, $a->fresh()->image_path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame('B revisi', $b->fresh()->option_text);
        $this->assertSame(2, $question->options()->count());
    }

    public function test_update_replaces_option_image(): void
    {
        $guru = $this->guru();
        [$quiz, $question, $a, $b, $path] = $this->setUpQuestion($guru);

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), [
            'prompt' => 'Soal',
            'options' => [
                0 => ['id' => $a->id, 'text' => '', 'image' => UploadedFile::fake()->image('baru.png')],
                1 => ['id' => $b->id, 'text' => 'B'],
            ] + $this->blank(),
            'correct' => 1,
        ])->assertRedirect();

        $a->refresh();
        $this->assertNotSame($path, $a->image_path);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists($a->image_path);
    }

    public function test_update_removes_option_image_when_option_still_has_text(): void
    {
        $guru = $this->guru();
        [$quiz, $question, $a, $b, $path] = $this->setUpQuestion($guru);

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), [
            'prompt' => 'Soal',
            'options' => [
                0 => ['id' => $a->id, 'text' => 'A kini bertulisan', 'remove_image' => '1'],
                1 => ['id' => $b->id, 'text' => 'B'],
            ] + $this->blank(),
            'correct' => 1,
        ])->assertRedirect();

        $a->refresh();
        $this->assertNull($a->image_path);
        $this->assertSame('A kini bertulisan', $a->option_text);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_removing_the_only_content_of_an_option_drops_it(): void
    {
        $guru = $this->guru();
        [$quiz, $question, $a, $b, $path] = $this->setUpQuestion($guru);
        $c = QuestionOption::factory()->for($question)->create(['option_text' => 'C', 'sort_order' => 2]);

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), [
            'prompt' => 'Soal',
            'options' => [
                0 => ['id' => $a->id, 'text' => '', 'remove_image' => '1'],
                1 => ['id' => $b->id, 'text' => 'B'],
                2 => ['id' => $c->id, 'text' => 'C'],
            ] + [3 => ['text' => ''], 4 => ['text' => '']],
            'correct' => 1,
        ])->assertRedirect();

        $this->assertDatabaseMissing('question_options', ['id' => $a->id]);
        Storage::disk('public')->assertMissing($path);
        $this->assertSame(['B', 'C'], $question->options()->orderBy('sort_order')->pluck('option_text')->all());
    }

    public function test_option_with_only_an_image_is_valid_and_correct_answer_may_be_an_image(): void
    {
        $guru = $this->guru();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        Storage::fake('public');

        $this->actingAs($guru)->post(route('guru.soal.store', $quiz), [
            'prompt' => 'Mana gambar kucing?',
            'options' => [
                0 => ['text' => '', 'image' => UploadedFile::fake()->image('anjing.png')],
                1 => ['text' => '', 'image' => UploadedFile::fake()->image('kucing.png')],
            ] + $this->blank(),
            'correct' => 1,
        ])->assertRedirect(route('guru.kuis.show', $quiz));

        $options = Question::firstWhere('prompt', 'Mana gambar kucing?')->options()->orderBy('sort_order')->get();
        $this->assertCount(2, $options);
        $this->assertNull($options[0]->option_text);
        Storage::disk('public')->assertExists($options[0]->image_path);
        Storage::disk('public')->assertExists($options[1]->image_path);
        $this->assertTrue($options[1]->is_correct);
    }

    public function test_correct_answer_cannot_point_to_an_empty_option(): void
    {
        $guru = $this->guru();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();

        $this->actingAs($guru)->post(route('guru.soal.store', $quiz), [
            'prompt' => 'Soal',
            'options' => [0 => ['text' => 'A'], 1 => ['text' => 'B']] + $this->blank(),
            'correct' => 3,
        ])->assertSessionHasErrors('correct');

        $this->assertSame(0, Question::where('quiz_id', $quiz->id)->count());
    }

    public function test_invalid_option_image_is_rejected(): void
    {
        $guru = $this->guru();
        [$quiz, $question, $a, $b] = $this->setUpQuestion($guru);

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), [
            'prompt' => 'Soal',
            'options' => [
                0 => ['id' => $a->id, 'text' => '', 'image' => UploadedFile::fake()->create('bukan.pdf', 10, 'application/pdf')],
                1 => ['id' => $b->id, 'text' => 'B'],
            ] + $this->blank(),
            'correct' => 1,
        ])->assertSessionHasErrors('options.0.image');
    }

    public function test_foreign_option_id_is_ignored_and_not_modified(): void
    {
        $guru = $this->guru();
        [$quiz, $question, $a, $b] = $this->setUpQuestion($guru);
        $foreign = QuestionOption::factory()->create(['option_text' => 'Milik soal lain']);

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), [
            'prompt' => 'Soal',
            'options' => [
                0 => ['id' => $foreign->id, 'text' => 'Dibajak'],
                1 => ['id' => $b->id, 'text' => 'B'],
            ] + $this->blank(),
            'correct' => 1,
        ])->assertRedirect();

        $this->assertSame('Milik soal lain', $foreign->fresh()->option_text);
        $this->assertSame($foreign->question_id, $foreign->fresh()->question_id);
        $this->assertContains('Dibajak', $question->options()->pluck('option_text')->all());
    }

    public function test_show_page_displays_option_image(): void
    {
        $guru = $this->guru();
        [$quiz, , , , $path] = $this->setUpQuestion($guru);

        $this->actingAs($guru)->get(route('guru.kuis.show', $quiz))
            ->assertOk()
            ->assertSee($path);
    }
}
