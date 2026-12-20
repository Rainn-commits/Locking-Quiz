<?php

use App\Http\Controllers\Guru;
use App\Http\Controllers\Panel;
use App\Http\Middleware\EnsureAdminWeb;
use App\Http\Middleware\EnsureGuruWeb;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AkunController;

Route::get('/', function () {
    $user = auth('web')->user();

    return match ($user?->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'guru'  => redirect()->route('guru.dashboard'),
        default => redirect()->route('guru.login'),
    };
})->name('login');

Route::view('/lupa-password', 'auth.forgot-password')->name('password.forgot');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Panel\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Panel\AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

    Route::middleware(EnsureAdminWeb::class)->group(function () {
        Route::post('logout', [Panel\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Panel\DashboardController::class)->name('dashboard');
        Route::get('akun/password', [AkunController::class, 'editPassword'])->name('akun.password');
        Route::put('akun/password', [AkunController::class, 'updatePassword'])->middleware('throttle:10,1')->name('akun.password.update');

        Route::resource('guru', Panel\GuruController::class)->except('show');
        Route::get('siswa', [Panel\SiswaController::class, 'index'])->name('siswa.index');
        Route::delete('siswa/{id}', [Panel\SiswaController::class, 'destroy'])->whereNumber('id')->name('siswa.destroy');
        Route::get('impor-siswa', [Panel\ImporSiswaController::class, 'create'])->name('impor-siswa.create');
        Route::post('impor-siswa', [Panel\ImporSiswaController::class, 'store'])->name('impor-siswa.store');
        Route::get('impor-siswa/template', [Panel\ImporSiswaController::class, 'template'])->name('impor-siswa.template');

        Route::resource('jurusan', Panel\JurusanController::class)->except('show');
        Route::resource('kelas', Panel\KelasController::class)->except('show', 'edit', 'update')->parameters(['kelas' => 'kelas']);

        Route::get('riwayat-kuis', [Panel\RiwayatKuisController::class, 'index'])->name('riwayat-kuis.index');
        Route::get('riwayat-kuis/{quiz}', [Panel\RiwayatKuisController::class, 'show'])->name('riwayat-kuis.show');

        Route::get('siswa-banned', [Panel\SiswaBannedController::class, 'index'])->name('banned.index');
        Route::post('siswa-banned/unlock-semua', [Panel\SiswaBannedController::class, 'unlockAll'])->name('banned.unlock-all');
        Route::post('siswa-banned/{siswa}/unlock', [Panel\SiswaBannedController::class, 'unlock'])->name('banned.unlock');
        Route::post('siswa-banned/{siswa}/token', [Panel\SiswaBannedController::class, 'token'])->name('banned.token');
        Route::get('reset-password', [Panel\PasswordController::class, 'index'])->name('password.index');
        Route::get('reset-password/{user}', [Panel\PasswordController::class, 'edit'])->name('password.edit');
        Route::put('reset-password/{user}', [Panel\PasswordController::class, 'update'])->name('password.update');
        Route::get('audit-log', [Panel\AuditLogController::class, 'index'])->name('audit.index');
    });
});

Route::prefix('guru')->name('guru.')->group(function () {
    Route::get('login', [Guru\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Guru\AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

    Route::middleware(EnsureGuruWeb::class)->group(function () {
        Route::post('logout', [Guru\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [Guru\KelasController::class, 'index'])->name('dashboard');
        Route::get('akun/password', [AkunController::class, 'editPassword'])->name('akun.password');
        Route::put('akun/password', [AkunController::class, 'updatePassword'])->middleware('throttle:10,1')->name('akun.password.update');
        Route::get('kelas', fn () => redirect()->route('guru.dashboard'))->name('kelas.index');
        Route::get('kelas/buat', [Guru\KelasController::class, 'create'])->name('kelas.create');
        Route::post('kelas', [Guru\KelasController::class, 'store'])->name('kelas.store');
        Route::get('kelas/{kelas}/edit', [Guru\KelasController::class, 'edit'])->name('kelas.edit');
        Route::put('kelas/{kelas}', [Guru\KelasController::class, 'update'])->name('kelas.update');
        Route::delete('kelas/{kelas}', [Guru\KelasController::class, 'destroy'])->name('kelas.destroy');
        Route::resource('mapel', Guru\MapelController::class)->except('show')
            ->parameters(['mapel' => 'mapel']);
        Route::get('kuis', [Guru\QuizController::class, 'index'])->name('kuis.index');
        Route::get('kuis/{quiz}', [Guru\QuizController::class, 'show'])->whereNumber('quiz')->name('kuis.show');

        Route::get('kuis/buat', [Guru\KuisController::class, 'create'])->name('kuis.create');
        Route::post('kuis', [Guru\KuisController::class, 'store'])->name('kuis.store');
        Route::get('kuis/template-csv', [Guru\KuisController::class, 'template'])->name('kuis.template');

        Route::prefix('kuis/{quiz}')->whereNumber('quiz')->name('kuis.')->group(function () {
            Route::get('edit', [Guru\KuisController::class, 'edit'])->name('edit');
            Route::put('/', [Guru\KuisController::class, 'update'])->name('update');
            Route::delete('/', [Guru\KuisController::class, 'destroy'])->name('destroy');

            Route::get('impor', [Guru\KuisController::class, 'import'])->name('import');
            Route::post('impor', [Guru\KuisController::class, 'importStore'])->name('import.store');

            Route::get('pengaturan', [Guru\PengaturanKuisController::class, 'edit'])->name('pengaturan');
            Route::put('pengaturan', [Guru\PengaturanKuisController::class, 'update'])->name('pengaturan.update');
            Route::post('publikasi', [Guru\PengaturanKuisController::class, 'publish'])->name('publish');
            Route::post('tutup', [Guru\PengaturanKuisController::class, 'tutup'])->name('tutup');

            Route::get('hasil', [Guru\HasilKuisController::class, 'index'])->name('hasil');
            Route::get('hasil/pantau', [Guru\HasilKuisController::class, 'pantau'])->name('hasil.pantau');
            Route::post('hasil/buka-kunci/{siswa}', [Guru\HasilKuisController::class, 'bukaKunci'])
                ->whereNumber('siswa')->name('hasil.buka-kunci');
            Route::get('hasil/ekspor/{format}', [Guru\HasilKuisController::class, 'ekspor'])
                ->whereIn('format', ['csv', 'xlsx', 'pdf'])->name('hasil.ekspor');
        });

        Route::prefix('kuis/{quiz}/soal')->where(['quiz' => '[0-9]+', 'question' => '[0-9]+'])->scopeBindings()->group(function () {
            Route::get('create', [Guru\QuestionController::class, 'create'])->name('soal.create');
            Route::post('/', [Guru\QuestionController::class, 'store'])->name('soal.store');
            Route::get('{question}/edit', [Guru\QuestionController::class, 'edit'])->name('soal.edit');
            Route::put('{question}', [Guru\QuestionController::class, 'update'])->name('soal.update');
            Route::delete('{question}', [Guru\QuestionController::class, 'destroy'])->name('soal.destroy');
        });
    });
});
