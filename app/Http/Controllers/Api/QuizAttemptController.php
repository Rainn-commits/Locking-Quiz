<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAttemptAnswerRequest;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuizAttemptController extends Controller
{
    public function start(Request $request, Quiz $quiz): JsonResponse
    {
        $user = $request->user();

        abort_unless($quiz->bisaDikerjakanSekarangOleh($user), 404);

        $totalQuestions = $quiz->questions()->count();

        if ($totalQuestions === 0) {
            return response()->json(['message' => 'Quiz belum memiliki soal.'], 422);
        }

        return DB::transaction(function () use ($user, $quiz, $totalQuestions): JsonResponse {
            // Kunci baris user supaya dua request "mulai" bersamaan diproses berurutan.
            User::whereKey($user->id)->lockForUpdate()->first();

            $active = $user->attempts()
                ->where('quiz_id', $quiz->id)
                ->whereNull('submitted_at')
                ->latest('id')
                ->first();

            if ($active && ! $this->isExpired($active)) {
                return response()->json([
                    'message' => 'Attempt masih berjalan.',
                    'attempt' => $active,
                ]);
            }

            if ($active) {
                $this->finalize($active);
            }

            $sudahLulus = $user->attempts()
                ->where('quiz_id', $quiz->id)
                ->where('is_passed', true)
                ->exists();

            if ($sudahLulus) {
                return response()->json([
                    'message'    => 'Kamu sudah lulus kuis ini, jadi tidak bisa mengulang.',
                    'sudah_lulus' => true,
                ], 409);
            }

            $attempt = $user->attempts()->create([
                'quiz_id' => $quiz->id,
                'started_at' => now(),
                'total_questions' => $totalQuestions,
            ]);

            return response()->json([
                'message' => 'Attempt dimulai.',
                'attempt' => $attempt,
            ], 201);
        });
    }

    public function show(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);

        if ($this->isExpired($attempt)) {
            $this->finalize($attempt);
        }

        if ($attempt->submitted_at) {
            return response()->json([
                'message' => 'Attempt sudah dikumpulkan.',
                'result' => $this->resultPayload($attempt->fresh()),
            ], 422);
        }

        // $quiz = $attempt->quiz;

        // $questions = $quiz->questions()
        //     ->with(['options' => fn ($query) => $query->select('id', 'question_id', 'option_text', 'image_path', 'sort_order')
        //         ->orderBy('sort_order')->orderBy('id')])
        //     ->orderBy('sort_order')
        //     ->orderBy('id')
        //     ->get();

        // $acak = fn (int $id): int => crc32($attempt->id . ':' . $id);

        // if ($quiz->shuffle_questions) {
        //     $questions = $questions->sortBy(fn (Question $q) => $acak($q->id))->values();
        // }

        // if ($quiz->shuffle_options) {
        //     $questions->each(fn (Question $q) => $q->setRelation('options', $q->options->sortBy(fn ($o) => $acak($o->id))->values()));
        // }

        $questions = $this->soalUrut($attempt);

        $selected = $attempt->answers()->pluck('question_option_id', 'question_id');

        return response()->json([
            'attempt' => $attempt->fresh(),
            'remaining_seconds' => $this->remainingSeconds($attempt),
            'questions' => $questions->map(fn (Question $question): array => [
                'id' => $question->id,
                'prompt' => $question->prompt,
                'image_url' => $question->image_url,
                'points' => max(1, (int) $question->points),
                'selected_option_id' => $selected->get($question->id),
                'options' => $question->options->map(fn ($option): array => [
                    'id' => $option->id,
                    'text' => $option->option_text,
                    'image_url' => $option->image_url,
                ])->values(),
            ])->values(),
        ]);
    }

    public function saveAnswer(SaveAttemptAnswerRequest $request, QuizAttempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);

        if ($this->isExpired($attempt)) {
            $this->finalize($attempt);
        }

        if ($attempt->submitted_at) {
            return response()->json(['message' => 'Attempt sudah dikumpulkan.'], 422);
        }

        $data = $request->validated();
        $question = Question::findOrFail($data['question_id']);

        if ($question->quiz_id !== $attempt->quiz_id) {
            return response()->json(['message' => 'Soal bukan bagian dari quiz ini.'], 422);
        }

        $optionId = $data['question_option_id'] ?? null;
        $isCorrect = false;

        if ($optionId !== null) {
            $option = $question->options()->whereKey($optionId)->first();

            if (! $option) {
                return response()->json(['message' => 'Opsi tidak cocok dengan soal.'], 422);
            }

            $isCorrect = $option->is_correct;
        }

        $answer = QuizAttemptAnswer::updateOrCreate(
            ['quiz_attempt_id' => $attempt->id, 'question_id' => $question->id],
            ['question_option_id' => $optionId, 'is_correct' => $isCorrect],
        );

        return response()->json([
            'message' => 'Jawaban disimpan.',
            'answer' => $answer,
        ]);
    }

    public function submit(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);

        $this->finalize($attempt);

        return response()->json([
            'message' => 'Jawaban dikumpulkan.',
            'result' => $this->resultPayload($attempt->fresh()),
        ]);
    }

    public function result(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);

        if ($this->isExpired($attempt)) {
            $this->finalize($attempt);
        }

        if (! $attempt->submitted_at) {
            return response()->json(['message' => 'Attempt belum dikumpulkan.'], 422);
        }

        return response()->json([
            'result' => $this->resultPayload($attempt->fresh()),
        ]);
    }

    private function ensureOwner(Request $request, QuizAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
    }

    private function isExpired(QuizAttempt $attempt): bool
    {
        $minutes = $attempt->quiz->duration_minutes;

        if ($minutes === null || $attempt->submitted_at) {
            return false;
        }

        return $attempt->started_at->copy()->addMinutes($minutes)->isPast();
    }

    private function remainingSeconds(QuizAttempt $attempt): ?int
    {
        $minutes = $attempt->quiz->duration_minutes;

        if ($minutes === null) {
            return null;
        }

        $deadline = $attempt->started_at->copy()->addMinutes($minutes);

        return max(0, (int) Carbon::now()->diffInSeconds($deadline, false));
    }

    private function finalize(QuizAttempt $attempt): void
    {
        if ($attempt->submitted_at) {
            return;
        }

        DB::transaction(function () use ($attempt): void {
            $questions = $attempt->quiz->questions()->with('options')->get();
            $answers = $attempt->answers()->get()->keyBy('question_id');
            $correct = 0;
            $earned = 0;

            foreach ($questions as $question) {
                $answer = $answers->get($question->id);
                $option = $answer?->question_option_id
                    ? $question->options->firstWhere('id', $answer->question_option_id)
                    : null;
                $isCorrect = (bool) $option?->is_correct;

                if ($answer) {
                    $answer->update(['is_correct' => $isCorrect]);
                }

                if ($isCorrect) {
                    $correct++;
                    $earned += max(1, (int) $question->points);
                }
            }

            $total = $questions->count();
            $maxPoints = $questions->sum(fn (Question $q) => max(1, (int) $q->points));
            $score = $maxPoints > 0 ? (int) round($earned / $maxPoints * 100) : 0;

            $attempt->update([
                'submitted_at' => now(),
                'total_questions' => $total,
                'correct_answers' => $correct,
                'points_earned' => $earned,
                'points_total' => $maxPoints,
                'score' => $score,
                'is_passed' => $score >= $attempt->quiz->passing_score,
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function resultPayload(QuizAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'score' => $attempt->score,
            'is_passed' => $attempt->is_passed,
            'passing_score' => $attempt->quiz->passing_score,
            'correct_answers' => $attempt->correct_answers,
            'total_questions' => $attempt->total_questions,
            'points_earned' => $attempt->points_earned,
            'points_total' => $attempt->points_total,
            'started_at' => $attempt->started_at,
            'submitted_at' => $attempt->submitted_at,
        ];
    }

    private function soalUrut(QuizAttempt $attempt, bool $denganKunci = false)
{
    $quiz = $attempt->quiz;
    $kolom = ['id', 'question_id', 'option_text', 'image_path', 'sort_order'];

    if ($denganKunci) {
        $kolom[] = 'is_correct';
    }

    $questions = $quiz->questions()
        ->with(['options' => fn ($q) => $q->select($kolom)->orderBy('sort_order')->orderBy('id')])
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get();

    $acak = fn (int $id): int => crc32($attempt->id . ':' . $id);

    if ($quiz->shuffle_questions) {
        $questions = $questions->sortBy(fn (Question $q) => $acak($q->id))->values();
    }

    if ($quiz->shuffle_options) {
        $questions->each(fn (Question $q) => $q->setRelation(
            'options',
            $q->options->sortBy(fn ($o) => $acak($o->id))->values()
        ));
    }

    return $questions;
}

    public function review(Request $request, QuizAttempt $attempt): JsonResponse
{
    $this->ensureOwner($request, $attempt);

    if ($this->isExpired($attempt)) {
        $this->finalize($attempt);
    }

    $attempt->refresh();

    if (! $attempt->submitted_at) {
        return response()->json(['message' => 'Attempt belum dikumpulkan.'], 422);
    }

    $quiz = $attempt->quiz;

    if (! $quiz->pembahasanTerbukaUntuk($request->user())) {
        $akhir = $quiz->jadwalUntukKelas(Quiz::kelasIdSiswa($request->user()))['end_at'];

        return response()->json([
            'message'    => 'Pembahasan dibuka setelah jadwal kuis berakhir.',
            'dibuka_pada' => $akhir?->format('Y-m-d H:i:s'),
        ], 403);
    }

    $selected = $attempt->answers()->pluck('question_option_id', 'question_id');

    return response()->json([
        'result' => $this->resultPayload($attempt),
        'questions' => $this->soalUrut($attempt, true)->map(function (Question $q) use ($selected): array {
            $benar = $q->options->firstWhere('is_correct', true)?->id;
            $dipilih = $selected->get($q->id);

            return [
                'id' => $q->id,
                'prompt' => $q->prompt,
                'image_url' => $q->image_url,
                'points' => max(1, (int) $q->points),
                'selected_option_id' => $dipilih,
                'correct_option_id' => $benar,
                'is_correct' => $dipilih !== null && $dipilih === $benar,
                'explanation' => filled($q->explanation) ? $q->explanation : null,
                'options' => $q->options->map(fn ($o): array => [
                    'id' => $o->id,
                    'text' => $o->option_text,
                    'image_url' => $o->image_url,
                ])->values(),
            ];
        })->values(),
    ]);
}
}
