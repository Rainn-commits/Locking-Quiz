<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SiswaQuizController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $now = Carbon::now();

        $quizzes = Quiz::query()
            ->untukSiswa($request->user())
            ->with('kelas:kelas.id,kelas.nama')
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('start_at')->orWhere('start_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('end_at')->orWhere('end_at', '>=', $now))
            ->withCount('questions')
            ->latest()
            ->get();

        $attempts = $request->user()->attempts()
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->latest('id')
            ->get()
            ->keyBy('quiz_id');

        return response()->json([
            'quizzes' => $quizzes->map(fn (Quiz $quiz): array => array_merge($quiz->toArray(), [
                'last_attempt' => $this->attemptSummary($attempts->get($quiz->id)),
            ]))->values(),
        ]);
    }

    public function show(Request $request, Quiz $quiz): JsonResponse
    {
        abort_unless($this->isAvailable($quiz) && $quiz->bolehDiikutiOleh($request->user()), 404);

        $quiz->loadCount('questions')->load('kelas:kelas.id,kelas.nama');

        $attempt = $request->user()->attempts()
            ->where('quiz_id', $quiz->id)
            ->latest('id')
            ->first();

        return response()->json([
            'quiz' => array_merge($quiz->toArray(), [
                'last_attempt' => $this->attemptSummary($attempt),
            ]),
        ]);
    }

    private function isAvailable(Quiz $quiz): bool
    {
        $now = Carbon::now();

        return $quiz->status === 'published'
            && (! $quiz->start_at || Carbon::parse($quiz->start_at)->lte($now))
            && (! $quiz->end_at || Carbon::parse($quiz->end_at)->gte($now));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function attemptSummary(?QuizAttempt $attempt): ?array
    {
        if (! $attempt) {
            return null;
        }

        return [
            'id' => $attempt->id,
            'score' => $attempt->score,
            'is_passed' => $attempt->is_passed,
            'started_at' => $attempt->started_at,
            'submitted_at' => $attempt->submitted_at,
        ];
    }
}
