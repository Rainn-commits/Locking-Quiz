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
            ->when($kelas, fn ($query) => $query->whereHas('kelas', fn ($k) => $k->whereKey($kelas->id)))
            ->when($q !== '', fn ($query) => $query->whereRaw('LOWER(title) LIKE ?', ['%' . mb_strtolower($q) . '%']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $tanpaKelas = $request->user()->quizzes()->whereDoesntHave('kelas')->count();

        return view('guru.kuis.index', [
            'kuis'         => $kuis,
            'q'            => $q,
            'kelas'        => $kelas,
            'kelasBisaDihapus' => $kelas && $kelas->alasanTidakBisaDihapus() === null,
            'daftarStatus' => self::STATUS,
            'tanpaKelas'   => $tanpaKelas,
        ]);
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
