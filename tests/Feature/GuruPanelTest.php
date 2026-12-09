<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuatPengguna;
use Tests\Concerns\DiskPublik;
use Tests\TestCase;

class GuruPanelTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;
    use DiskPublik;

    private function guru(array $attrs = []): User
    {
        return $this->buatGuru($attrs + ['status' => 'active']);
    }

    private function quizWithQuestion(User $guru): array
    {
        $quiz = Quiz::factory()->for($guru, 'creator')->create();
        $question = Question::factory()->for($quiz)->create(['prompt' => 'Soal lama']);
        QuestionOption::factory()->for($question)->create(['option_text' => 'A lama', 'is_correct' => false, 'sort_order' => 0]);
        QuestionOption::factory()->for($question)->create(['option_text' => 'B lama', 'is_correct' => true, 'sort_order' => 1]);

        return [$quiz, $question];
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'prompt' => 'Berapa 2 + 2?',
            'options' => [
                0 => ['text' => '3'],
                1 => ['text' => '4'],
                2 => ['text' => ''],
                3 => ['text' => ''],
                4 => ['text' => ''],
            ],
            'correct' => 1,
        ], $overrides);
    }

    public function test_guest_is_redirected_to_guru_login(): void
    {
        $this->get('/guru')->assertRedirect(route('guru.login'));
    }

    public function test_non_guru_cannot_open_guru_panel(): void
    {
        $admin = $this->buatUser(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->get('/guru')->assertRedirect(route('guru.login'));
    }

    public function test_inactive_guru_is_logged_out(): void
    {
        $guru = $this->guru(['status' => 'inactive']);

        $this->actingAs($guru)->get('/guru')->assertRedirect(route('guru.login'));
        $this->assertGuest();
    }

    public function test_guru_can_login_and_wrong_password_is_rejected(): void
    {
        $guru = $this->guru(['email' => 'guru@sekolah.test']);

        $this->post('/guru/login', ['email' => 'guru@sekolah.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/guru/login', ['email' => 'guru@sekolah.test', 'password' => 'password'])
            ->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs($guru);
    }

    public function test_dashboard_lists_only_own_quizzes(): void
    {
        $guru = $this->guru();
        Quiz::factory()->for($guru, 'creator')->create(['title' => 'Kuis Milik Saya']);
        Quiz::factory()->for($this->guru(), 'creator')->create(['title' => 'Kuis Guru Lain']);

        $this->actingAs($guru)->get('/guru/kuis')
            ->assertOk()
            ->assertSee('Kuis Milik Saya')
            ->assertDontSee('Kuis Guru Lain');
    }

    public function test_dashboard_shows_class_page_before_quizzes(): void
    {
        $guru = $this->guru();
        $jurusan = \App\Models\Jurusan::create(['kode' => 'PBK', 'nama' => 'Perbankan']);
        $tingkat = \App\Models\TingkatKelas::create(['angka' => 10, 'romawi' => 'X']);
        $kelas = \App\Models\Kelas::simpan(['jurusan_id' => $jurusan->id, 'tingkat_id' => $tingkat->id, 'nomor' => 1]);
        Quiz::factory()->for($guru, 'creator')->create(['title' => 'Kuis Milik Saya'])->kelas()->sync([$kelas->id]);
        Quiz::factory()->for($guru, 'creator')->create(['title' => 'Kuis Kelas Lain']);

        $this->actingAs($guru)->get('/guru')
            ->assertOk()
            ->assertSee('X Perbankan 1')
            ->assertSee(route('guru.kuis.index', ['kelas_id' => $kelas->id]), false)
            ->assertDontSee('Kuis Milik Saya');

        $this->actingAs($guru)->get(route('guru.kuis.index', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('X Perbankan 1')
            ->assertSee('Kuis Milik Saya')
            ->assertDontSee('Kuis Kelas Lain');
    }

    public function test_edit_form_is_prefilled_with_question_and_options(): void
    {
        $guru = $this->guru();
        [$quiz, $question] = $this->quizWithQuestion($guru);

        $this->actingAs($guru)->get(route('guru.soal.edit', [$quiz, $question]))
            ->assertOk()
            ->assertSee('Soal lama')
            ->assertSee('A lama')
            ->assertSee('B lama');
    }

    public function test_guru_updates_question_text_options_and_correct_answer(): void
    {
        $guru = $this->guru();
        [$quiz, $question] = $this->quizWithQuestion($guru);

        $this->actingAs($guru)
            ->put(route('guru.soal.update', [$quiz, $question]), $this->payload([
                'prompt' => 'Soal baru',
                'options' => [
                    0 => ['text' => 'Satu'],
                    1 => ['text' => 'Dua'],
                    2 => ['text' => 'Tiga'],
                    3 => ['text' => ''],
                    4 => ['text' => ''],
                ],
                'correct' => 2,
            ]))
            ->assertRedirect(route('guru.kuis.show', $quiz));

        $question->refresh();
        $this->assertSame('Soal baru', $question->prompt);

        $options = $question->options()->orderBy('sort_order')->get();
        $this->assertSame(['Satu', 'Dua', 'Tiga'], $options->pluck('option_text')->all());
        $this->assertSame([false, false, true], $options->pluck('is_correct')->all());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $guru->id, 'action' => 'update_soal', 'entity_id' => $question->id]);
    }

    public function test_update_replaces_and_removes_image(): void
    {
        Storage::fake('public');
        $guru = $this->guru();
        [$quiz, $question] = $this->quizWithQuestion($guru);

        $question->update(['image_path' => UploadedFile::fake()->image('lama.png')->store('questions', 'public')]);
        $lama = $question->image_path;

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), $this->payload([
            'image' => UploadedFile::fake()->image('baru.png'),
        ]))->assertRedirect();

        $question->refresh();
        $this->assertNotSame($lama, $question->image_path);
        $this->diskPublik()->assertMissing($lama);
        $this->diskPublik()->assertExists($question->image_path);

        $baru = $question->image_path;
        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), $this->payload([
            'remove_image' => '1',
        ]))->assertRedirect();

        $this->assertNull($question->fresh()->image_path);
        $this->diskPublik()->assertMissing($baru);
    }

    public function test_update_without_image_keeps_existing_image(): void
    {
        Storage::fake('public');
        $guru = $this->guru();
        [$quiz, $question] = $this->quizWithQuestion($guru);
        $path = UploadedFile::fake()->image('soal.png')->store('questions', 'public');
        $question->update(['image_path' => $path]);

        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $question]), $this->payload())->assertRedirect();

        $this->assertSame($path, $question->fresh()->image_path);
        $this->diskPublik()->assertExists($path);
    }

    public function test_update_requires_two_options_and_a_filled_correct_answer(): void
    {
        $guru = $this->guru();
        [$quiz, $question] = $this->quizWithQuestion($guru);
        $url = route('guru.soal.update', [$quiz, $question]);

        $this->actingAs($guru)->put($url, $this->payload([
            'options' => [0 => ['text' => 'Hanya satu'], 1 => ['text' => ''], 2 => ['text' => ''], 3 => ['text' => ''], 4 => ['text' => '']],
            'correct' => 0,
        ]))->assertSessionHasErrors('options');

        $this->actingAs($guru)->put($url, $this->payload(['correct' => 3]))->assertSessionHasErrors('correct');
        $this->actingAs($guru)->put($url, $this->payload(['correct' => null]))->assertSessionHasErrors('correct');
        $this->actingAs($guru)->put($url, $this->payload(['prompt' => '']))->assertSessionHasErrors('prompt');

        $this->assertSame('Soal lama', $question->fresh()->prompt);
        $this->assertSame(['A lama', 'B lama'], $question->options()->orderBy('sort_order')->pluck('option_text')->all());
    }

    public function test_other_guru_cannot_open_update_or_delete_question(): void
    {
        [$quiz, $question] = $this->quizWithQuestion($this->guru());
        $intruder = $this->guru();

        $this->actingAs($intruder)->get(route('guru.soal.edit', [$quiz, $question]))->assertForbidden();
        $this->actingAs($intruder)->put(route('guru.soal.update', [$quiz, $question]), $this->payload())->assertForbidden();
        $this->actingAs($intruder)->delete(route('guru.soal.destroy', [$quiz, $question]))->assertForbidden();
        $this->actingAs($intruder)->get(route('guru.kuis.show', $quiz))->assertForbidden();

        $this->assertSame('Soal lama', $question->fresh()->prompt);
    }

    public function test_question_from_another_quiz_returns_404(): void
    {
        $guru = $this->guru();
        [$quiz] = $this->quizWithQuestion($guru);
        [, $otherQuestion] = $this->quizWithQuestion($guru);

        $this->actingAs($guru)->get(route('guru.soal.edit', [$quiz, $otherQuestion]))->assertNotFound();
        $this->actingAs($guru)->put(route('guru.soal.update', [$quiz, $otherQuestion]), $this->payload())->assertNotFound();
    }

    public function test_guru_creates_and_deletes_question(): void
    {
        $guru = $this->guru();
        $quiz = Quiz::factory()->for($guru, 'creator')->create();

        $this->actingAs($guru)->post(route('guru.soal.store', $quiz), $this->payload())
            ->assertRedirect(route('guru.kuis.show', $quiz));

        $question = Question::firstWhere('prompt', 'Berapa 2 + 2?');
        $this->assertNotNull($question);
        $this->assertSame(1, $question->options()->where('is_correct', true)->count());
        $this->assertSame('4', $question->options()->where('is_correct', true)->value('option_text'));

        $this->actingAs($guru)->delete(route('guru.soal.destroy', [$quiz, $question]))
            ->assertRedirect(route('guru.kuis.show', $quiz));

        $this->assertModelMissing($question);
    }
}
