<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\ImporSiswaController;
use App\Http\Controllers\Admin\JurusanController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\RiwayatKuisController;
use App\Http\Controllers\Admin\SiswaBannedController;
use App\Http\Controllers\Admin\UserPasswordController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BiodataController;
use App\Http\Controllers\Api\PengaturanUjianController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuizAttemptController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\SiswaQuizController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\UnlockTokenController;
use App\Http\Controllers\Siswa\KodeAksesController;
use App\Http\Controllers\Siswa\PelanggaranController;
use App\Http\Controllers\Siswa\ProfilController as SiswaProfilController;
use App\Http\Controllers\Siswa\RiwayatController as SiswaRiwayatController;
use App\Http\Middleware\CekKodeAkses;
use App\Http\Middleware\TolakSiswaTerkunci;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:10,1');
    Route::post('/profile/foto', [ProfileController::class, 'updateFoto'])
    ->middleware('throttle:10,1');
});

Route::prefix('biodata')->where(['id' => '[0-9]+'])->group(function () {
    Route::post('/', [BiodataController::class, 'mulai']);
    Route::get('/{id}', [BiodataController::class, 'show']);
    Route::put('/{id}/nama', [BiodataController::class, 'simpanNama']);
    Route::put('/{id}/nis', [BiodataController::class, 'simpanNis']);
    Route::put('/{id}/jurusan', [BiodataController::class, 'simpanJurusan']);
    Route::put('/{id}/tingkat', [BiodataController::class, 'simpanTingkat']);
    Route::get('/{id}/kelas', [BiodataController::class, 'kelas']);
    Route::put('/{id}/kelas', [BiodataController::class, 'simpanKelas']);
    Route::post('/{id}/hubungkan', [BiodataController::class, 'hubungkan'])->middleware('auth:sanctum');
});

Route::get('/jurusan', [BiodataController::class, 'jurusan']);
Route::get('/tingkat-kelas', [BiodataController::class, 'tingkat']);

Route::prefix('admin')->group(function () {
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout'])->middleware('role:admin,guru');

        Route::middleware('role:admin,guru')->group(function () {
            Route::get('siswa-banned', [SiswaBannedController::class, 'index']);
            Route::post('siswa/{siswa}/unlock-token', [SiswaBannedController::class, 'issueToken']);
            Route::post('siswa/{siswa}/override', [SiswaBannedController::class, 'override']);

            Route::apiResource('jurusan', JurusanController::class)->except('show');
            Route::apiResource('kelas', KelasController::class)->except('show')
                ->parameters(['kelas' => 'kelas']);
        });

        Route::middleware('role:admin')->group(function () {
            Route::apiResource('guru', GuruController::class)->except('show');
            Route::patch('guru/{guru}/verify', [GuruController::class, 'verify']);
            Route::get('audit-logs', [AuditLogController::class, 'index']);
            Route::patch('users/{user}/reset-password', [UserPasswordController::class, 'update']);
            Route::get('siswa/import/template', [ImporSiswaController::class, 'template']);
            Route::post('siswa/import', [ImporSiswaController::class, 'store']);
            Route::get('riwayat-kuis', [RiwayatKuisController::class, 'index']);
            Route::get('riwayat-kuis/{quiz}', [RiwayatKuisController::class, 'show']);
        });
    });
});

Route::middleware(['auth:sanctum', 'role:siswa', 'throttle:5,1,unlock-token'])
    ->post('/unlock-token/redeem', [UnlockTokenController::class, 'redeem']);
Route::middleware(['auth:sanctum', 'can:manage-question'])->group(function () {
    Route::get('/guru/ping', fn () => response()->json(['message' => 'Halo, Guru!']));

    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::post('/subjects', [SubjectController::class, 'store']);
    Route::put('/subjects/{subject}', [SubjectController::class, 'update']);
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);

    Route::apiResource('quizzes', QuizController::class);

    Route::scopeBindings()->group(function () {
        Route::apiResource('quizzes.questions', QuestionController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('quizzes/{quiz}/publish', [QuizController::class, 'publish']);
    });
    Route::post('quizzes/{quiz}/questions/import', [QuestionController::class, 'import']);

    Route::get('quizzes/{quiz}/pengaturan-ujian', [PengaturanUjianController::class, 'show']);
    Route::put('quizzes/{quiz}/pengaturan-ujian', [PengaturanUjianController::class, 'update']);
});

Route::middleware(['auth:sanctum', 'role:siswa'])->prefix('siswa')->group(function () {
    Route::get('quizzes', [SiswaQuizController::class, 'index']);
    Route::get('mapel', [SiswaQuizController::class, 'mapel']);
    Route::get('quizzes/{quiz}', [SiswaQuizController::class, 'show']);

    Route::post('quizzes/{quiz}/attempts', [QuizAttemptController::class, 'start'])
        ->middleware([TolakSiswaTerkunci::class, CekKodeAkses::class, 'throttle:10,1,siswa-kuis']);

    Route::get('attempts/{attempt}', [QuizAttemptController::class, 'show']);
    Route::post('attempts/{attempt}/answers', [QuizAttemptController::class, 'saveAnswer'])->middleware(TolakSiswaTerkunci::class);
    Route::post('attempts/{attempt}/submit', [QuizAttemptController::class, 'submit'])->middleware(TolakSiswaTerkunci::class);
    Route::get('attempts/{attempt}/result', [QuizAttemptController::class, 'result']);
    Route::get('attempts/{attempt}/review', [QuizAttemptController::class, 'review']);

    Route::post('kode-akses', [KodeAksesController::class, 'cari'])->middleware('throttle:10,1,siswa-kuis');
    Route::post('attempts/{attempt}/violations', [PelanggaranController::class, 'store'])->middleware('throttle:30,1,siswa-pelanggaran');
    Route::get('riwayat', [SiswaRiwayatController::class, 'index']);

    Route::get('profil', [SiswaProfilController::class, 'show']);
    Route::put('profil', [SiswaProfilController::class, 'update']);
    Route::put('profil/password', [SiswaProfilController::class, 'password']);
});
