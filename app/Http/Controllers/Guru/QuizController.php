<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class QuizController extends Controller
{
    public const STATUS = ['draft' => 'Draft', 'published' => 'Dipublikasikan'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $kelas = Kelas::find($request->integer('kelas_id') ?: null);

        $kuis = $request->user()->quizzes()
            ->withCount('questions')
            ->with('kelas:kelas.id,kelas.nama')
            ->when($kelas, fn ($query) => $query->where(fn ($w) => $w
                ->whereHas('kelas', fn ($k) => $k->whereKey($kelas->id))
                ->orWhereDoesntHave('kelas')))
            ->when($q !== '', fn ($query) => $query->whereRaw('LOWER(title) LIKE ?', ['%' . mb_strtolower($q) . '%']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('guru.kuis.index', ['kuis' => $kuis, 'q' => $q, 'kelas' => $kelas, 'daftarStatus' => self::STATUS]);
    }

    public function show(Quiz $quiz)
    {
        Gate::authorize('view', $quiz);

        $quiz->load([
            'kelas:kelas.id,kelas.nama',
            'questions' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            'questions.options' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
        ]);

        return view('guru.kuis.show', ['kuis' => $quiz, 'daftarStatus' => self::STATUS]);
    }
}
