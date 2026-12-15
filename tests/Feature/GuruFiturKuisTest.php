<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizViolation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SiswaBerkelas;
use Tests\TestCase;

class GuruFiturKuisTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SiswaBerkelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanKelasUji();
        foreach (['Matematika', 'Bahasa Inggris', 'Bahasa Indonesia'] as $nama) {
            \App\Models\Subject::create(['name' => $nama]);
        }
    }

    private function guru(): User
    {
        return User::factory()->guru()->create(['status' => 'active']);
    }

    private function buatKelas(string $nama = 'X MIPA 1', int $nomor = 1): int
    {
        $jurusan = DB::table('jurusan')->where('kode', 'MIPA')->value('id')
            ?? DB::table('jurusan')->insertGetId(['kode' => 'MIPA', 'nama' => 'MIPA', 'created_at' => now(), 'updated_at' => now()]);
        $tingkat = DB::table('tingkat_kelas')->where('angka', 10)->value('id')
            ?? DB::table('tingkat_kelas')->insertGetId(['angka' => 10, 'romawi' => 'X']);

        return DB::table('kelas')->insertGetId(['jurusan_id' => $jurusan, 'tingkat_id' => $tingkat, 'nomor' => $nomor, 'nama' => $nama, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function kuis(User $guru, int $jumlahSoal = 3, array $attr = []): Quiz
    {
        $quiz = Quiz::factory()->for($guru, 'creator')->create($attr + ['status' => 'published', 'start_at' => null, 'end_at' => null, 'duration_minutes' => 30]);
        for ($i = 0; $i < $jumlahSoal; $i++) {
            $q = Question::factory()->for($quiz)->create(['prompt' => "Soal $i", 'sort_order' => $i]);
            foreach (['A', 'B', 'C', 'D'] as $j => $h) {
                QuestionOption::factory()->for($q)->create(['option_text' => "$h$i", 'is_correct' => $j === 1, 'sort_order' => $j]);
            }
        }

        return $quiz;
    }

    public function test_buat_kuis_lalu_impor_csv_dan_edit_hapus(): void
    {
        $guru = $this->guru();
        $this->actingAs($guru)->get('/guru/kuis')->assertOk()->assertSee('Buat Kuis');
        $this->get('/guru/kuis/buat')->assertOk();

        $kelas = $this->buatKelas();
        $this->post('/guru/kuis', ['title' => 'Tanpa kelas', 'subject' => 'Matematika'])->assertSessionHasErrors('kelas_ids');
        $res = $this->post('/guru/kuis', ['title' => 'UH Bab 1', 'subject' => 'Matematika', 'kelas_ids' => [$kelas]]);
        $quiz = Quiz::where('title', 'UH Bab 1')->firstOrFail();
        $res->assertRedirect(route('guru.kuis.show', $quiz));
        $this->get(route('guru.kuis.show', $quiz))->assertOk()->assertSee('Tambah Soal')->assertSee('Impor CSV');

        $this->get(route('guru.kuis.import', $quiz))->assertOk()->assertSee('Unggah File CSV');
        $this->get(route('guru.kuis.template'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = UploadedFile::fake()->createWithContent('soal.csv', "soal,a,b,c,d,jawaban\n2+2?,3,4,5,6,B\nIbukota?,Bandung,Jakarta,,,B\n");
        $this->post(route('guru.kuis.import.store', $quiz), ['file' => $csv])->assertRedirect(route('guru.kuis.import', $quiz));
        $this->assertSame(2, $quiz->questions()->count());
        $this->get(route('guru.kuis.import', $quiz))->assertOk()->assertSee(route('guru.soal.edit', [$quiz, $quiz->questions()->first()]));

        $this->get(route('guru.kuis.edit', $quiz))->assertOk();
        $this->put(route('guru.kuis.update', $quiz), ['title' => 'UH Bab 1 (revisi)', 'subject' => 'Bahasa Inggris', 'kelas_ids' => [$kelas]])
            ->assertRedirect(route('guru.kuis.show', $quiz));
        $this->assertSame('UH Bab 1 (revisi)', $quiz->fresh()->title);
        $this->assertSame('Bahasa Inggris', $quiz->fresh()->subject);
        $this->put(route('guru.kuis.update', $quiz), ['title' => 'X', 'subject' => 'Fisika', 'kelas_ids' => [$kelas]])->assertSessionHasErrors('subject');
        $this->post('/guru/kuis', ['title' => 'Y', 'subject' => 'Fisika', 'kelas_ids' => [$kelas]])->assertSessionHasErrors('subject');
        $this->get('/guru/kuis/buat')->assertSee('<option value="Bahasa Indonesia"', false);

        $this->get(route('guru.kuis.show', $quiz))->assertOk()->assertSee('Pengaturan Ujian')->assertSee('Hasil &amp; Pantau', false);

        $this->delete(route('guru.kuis.destroy', $quiz))->assertRedirect(route('guru.kuis.index'));
        $this->assertDatabaseMissing('quizzes', ['id' => $quiz->id]);
    }

    public function test_kuis_yang_sudah_dikerjakan_tidak_bisa_dihapus_dan_guru_lain_ditolak(): void
    {
        $guru = $this->guru();
        $quiz = $this->kuis($guru);
        $quiz->attempts()->create(['user_id' => User::factory()->create()->id, 'started_at' => now(), 'total_questions' => 3]);

        $this->actingAs($guru)->from('/guru/kuis')->delete(route('guru.kuis.destroy', $quiz))->assertRedirect('/guru/kuis')->assertSessionHas('error');
        $this->assertDatabaseHas('quizzes', ['id' => $quiz->id]);

        $lain = $this->guru();
        $this->actingAs($lain)->get(route('guru.kuis.edit', $quiz))->assertForbidden();
        $this->get(route('guru.kuis.pengaturan', $quiz))->assertForbidden();
        $this->get(route('guru.kuis.hasil', $quiz))->assertForbidden();
        $this->get(route('guru.kuis.hasil.ekspor', [$quiz, 'csv']))->assertForbidden();
        $this->post(route('guru.kuis.publish', $quiz))->assertForbidden();
    }

    public function test_pengaturan_ujian_dan_publikasi(): void
    {
        $guru = $this->guru();
        $quiz = $this->kuis($guru, 2, ['status' => 'draft']);
        $this->actingAs($guru)->get(route('guru.kuis.pengaturan', $quiz))->assertOk()->assertSee('Kode Akses');

        $this->put(route('guru.kuis.pengaturan.update', $quiz), [
            'start_at' => '2026-12-10T08:00', 'end_at' => '2026-12-10T07:00',
            'passing_score' => 75, 'max_violations' => 3, 'mode_kode' => 'manual', 'kode_akses' => '',
        ])->assertSessionHasErrors(['end_at', 'kode_akses']);

        $this->put(route('guru.kuis.pengaturan.update', $quiz), [
            'start_at' => '2026-12-10T08:00', 'end_at' => '2026-12-10T10:00', 'duration_minutes' => 45,
            'passing_score' => 75, 'max_violations' => 5, 'mode_kode' => 'manual', 'kode_akses' => 'uhmtk1',
            'shuffle_questions' => '1', 'shuffle_options' => '1',
        ])->assertRedirect(route('guru.kuis.pengaturan', $quiz))->assertSessionHasNoErrors();

        $quiz->refresh();
        $this->assertSame('UHMTK1', $quiz->access_code);
        $this->assertSame(75, $quiz->passing_score);
        $this->assertSame(5, $quiz->max_violations);
        $this->assertSame(45, $quiz->duration_minutes);
        $this->assertTrue($quiz->shuffle_questions && $quiz->shuffle_options);
        $this->assertSame('2026-12-10 08:00', \Illuminate\Support\Carbon::parse($quiz->start_at)->format('Y-m-d H:i'));

        $this->put(route('guru.kuis.pengaturan.update', $quiz), ['passing_score' => 70, 'max_violations' => 3, 'mode_kode' => 'otomatis']);
        $this->assertSame('UHMTK1', $quiz->fresh()->access_code);
        $this->assertFalse($quiz->fresh()->shuffle_questions);
        $this->put(route('guru.kuis.pengaturan.update', $quiz), ['passing_score' => 70, 'max_violations' => 3, 'mode_kode' => 'otomatis', 'ganti_kode' => 1]);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $quiz->fresh()->access_code);
        $this->assertNotSame('UHMTK1', $quiz->fresh()->access_code);
        $this->put(route('guru.kuis.pengaturan.update', $quiz), ['passing_score' => 70, 'max_violations' => 3, 'mode_kode' => 'tanpa']);
        $this->assertNull($quiz->fresh()->access_code);

        $quiz->kelas()->detach();
        $this->post(route('guru.kuis.publish', $quiz))->assertSessionHas('error');
        $this->assertSame('draft', $quiz->fresh()->status);
        $quiz->kelas()->sync([$this->buatKelas()]);

        $this->post(route('guru.kuis.publish', $quiz))->assertSessionHas('success');
        $this->assertSame('published', $quiz->fresh()->status);
        $this->post(route('guru.kuis.tutup', $quiz))->assertSessionHas('success');
        $this->assertSame('draft', $quiz->fresh()->status);

        $quiz->questions()->first()->options()->update(['is_correct' => false]);
        $this->post(route('guru.kuis.publish', $quiz))->assertSessionHas('error');
        $this->assertSame('draft', $quiz->fresh()->status);

        $kosong = Quiz::factory()->for($guru, 'creator')->create(['status' => 'draft']);
        $this->post(route('guru.kuis.publish', $kosong))->assertSessionHas('error');
    }

    public function test_acak_soal_dan_jawaban_konsisten_per_attempt(): void
    {
        $guru = $this->guru();
        $quiz = $this->kuis($guru, 12, ['shuffle_questions' => true, 'shuffle_options' => true]);
        $urutanAsli = $quiz->questions()->orderBy('sort_order')->pluck('id')->all();

        $ambil = function (User $siswa) use ($quiz) {
            Sanctum::actingAs($siswa);
            $id = $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->json('attempt.id');
            $a = $this->getJson("/api/siswa/attempts/$id")->assertOk()->json('questions');
            $b = $this->getJson("/api/siswa/attempts/$id")->json('questions');
            $this->assertSame($a, $b, 'Urutan harus sama setiap kali dibuka');
            $this->assertArrayHasKey('image_url', $a[0]['options'][0]);

            return $a;
        };

        $s1 = $ambil($this->siswaBerkelas());
        $s2 = $ambil($this->siswaBerkelas());
        $this->assertEqualsCanonicalizing($urutanAsli, array_column($s1, 'id'));
        $this->assertNotSame(array_column($s1, 'id'), array_column($s2, 'id'));
        $this->assertNotSame($urutanAsli, array_column($s1, 'id'));

        $quiz->update(['shuffle_questions' => false, 'shuffle_options' => false]);
        $s3 = $ambil($this->siswaBerkelas());
        $this->assertSame($urutanAsli, array_column($s3, 'id'));
        $this->assertSame(['A0', 'B0', 'C0', 'D0'], array_column($s3[0]['options'], 'text'));
    }

    public function test_hasil_pantau_pelanggaran_rekap_dan_ekspor(): void
    {
        $guru = $this->guru();
        $quiz = $this->kuis($guru, 4, ['passing_score' => 70]);

        $kelas = $this->buatKelas();
        $quiz->kelas()->sync([$kelas]);

        $buatSiswa = function (string $nama, string $nis) use ($kelas) {
            $u = User::factory()->create(['name' => $nama, 'role' => 'siswa']);
            DB::table('siswa')->insert(['user_id' => $u->id, 'nama_lengkap' => $nama, 'nis' => $nis, 'kelas_id' => $kelas, 'created_at' => now(), 'updated_at' => now()]);

            return $u;
        };
        $ani = $buatSiswa('Ani', '1001');
        $budi = $buatSiswa('Budi', '1002');
        $citra = $buatSiswa('Citra', '1003');
        $buatSiswa('Dodi', '1004'); 

        Sanctum::actingAs($ani);
        $aid = $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->json('attempt.id');
        foreach ($quiz->questions as $q) {
            $this->postJson("/api/siswa/attempts/$aid/answers", ['question_id' => $q->id, 'question_option_id' => $q->options->firstWhere('is_correct', true)->id]);
        }
        $this->postJson("/api/siswa/attempts/$aid/submit")->assertOk();

        Sanctum::actingAs($budi);
        $bid = $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->json('attempt.id');
        $q0 = $quiz->questions->first();
        $this->postJson("/api/siswa/attempts/$bid/answers", ['question_id' => $q0->id, 'question_option_id' => $q0->options->firstWhere('is_correct', true)->id]);
        $this->postJson("/api/siswa/attempts/$bid/violations", ['jenis' => 'keluar_aplikasi'])->assertSuccessful();
        $this->postJson("/api/siswa/attempts/$bid/violations", ['jenis' => 'screenshot', 'keterangan' => 'Tombol screenshot'])->assertSuccessful();
        $this->postJson("/api/siswa/attempts/$bid/submit")->assertOk();

        Sanctum::actingAs($citra);
        $cid = $this->postJson("/api/siswa/quizzes/{$quiz->id}/attempts")->json('attempt.id');
        foreach ($quiz->questions->take(2) as $q) {
            $this->postJson("/api/siswa/attempts/$cid/answers", ['question_id' => $q->id, 'question_option_id' => $q->options->first()->id]);
        }

        $this->app['auth']->forgetGuards();
        $this->actingAs($guru, 'web');

        $html = $this->get(route('guru.kuis.hasil', $quiz))->assertOk();
        $html->assertSee('Rekap Nilai')->assertSee('Ani')->assertSee('Budi')->assertSee('Citra')
            ->assertSee('X MIPA 1')->assertSee('Mengambil screenshot')->assertSee('Sedang mengerjakan');

        $this->get(route('guru.kuis.hasil', [$quiz, 'kelas_id' => $kelas]))->assertOk()->assertSee('Belum Mengerjakan')->assertSee('Dodi');

        $j = $this->getJson(route('guru.kuis.hasil.pantau', $quiz))->assertOk()->json();
        $this->assertSame(3, $j['ringkasan']['peserta']);
        $this->assertSame(2, $j['ringkasan']['selesai']);
        $this->assertSame(1, $j['ringkasan']['lulus']);
        $this->assertSame(1, $j['ringkasan']['mengerjakan']);
        $this->assertSame(62.5, (float) $j['ringkasan']['rata_rata']);
        $this->assertSame(2, $j['ringkasan']['pelanggaran']);
        $this->assertSame('Citra', $j['mengerjakan'][0]['nama']);
        $this->assertSame(2, $j['mengerjakan'][0]['dijawab']);
        $this->assertCount(2, $j['pelanggaran_terbaru']);

        $csv = $this->get(route('guru.kuis.hasil.ekspor', [$quiz, 'csv']))->assertOk();
        $isi = $csv->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF\"No\";\"Nama\"", $isi);
        $this->assertStringContainsString('"Ani";"1001";"X MIPA 1";"Selesai"', $isi);
        $this->assertStringContainsString('"Belum lulus"', $isi);

        $xlsx = $this->get(route('guru.kuis.hasil.ekspor', [$quiz, 'xlsx']))->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'x') . '.xlsx';
        file_put_contents($file, $xlsx->getContent());
        $this->assertSame("PK\x03\x04", substr($xlsx->getContent(), 0, 4));
        @copy($file, '/tmp/uji-rekap.xlsx');

        $this->get(route('guru.kuis.hasil.ekspor', [$quiz, 'pdf']))->assertOk()->assertSee('Cetak / Simpan PDF')->assertSee('Budi');
        $this->get('/guru/kuis/' . $quiz->id . '/hasil/ekspor/doc')->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        /** @var User $admin */
        $this->actingAs($admin, 'web')->get(route('admin.riwayat-kuis.show', $quiz))->assertOk()
            ->assertSee('Peserta & Nilai', false)->assertSee('Ani')->assertSee('100');
    }
}
