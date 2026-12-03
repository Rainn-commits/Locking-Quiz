<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $riwayat = $request->user()->attempts()
            ->with('quiz:id,title,subject,passing_score,duration_minutes')
            ->withCount('violations')
            ->latest('started_at')
            ->latest('id')
            ->get()
            ->map(fn (QuizAttempt $a) => [
                'attempt_id'         => $a->id,
                'quiz'               => [
                    'id'      => $a->quiz->id,
                    'title'   => $a->quiz->title,
                    'subject' => $a->quiz->subject,
                ],
                'status'             => $a->submitted_at ? 'selesai' : 'berlangsung',
                'score'              => $a->score,
                'is_passed'          => $a->is_passed,
                'passing_score'      => $a->quiz->passing_score,
                'correct_answers'    => $a->correct_answers,
                'total_questions'    => $a->total_questions,
                'jumlah_pelanggaran' => $a->violations_count,
                'started_at'         => $a->started_at,
                'submitted_at'       => $a->submitted_at,
            ]);

        return response()->json(['riwayat' => $riwayat]);
    }
}
