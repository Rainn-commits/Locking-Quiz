<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PengaturanUjianController extends Controller
{
    private const HURUF_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function show(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        return response()->json(['pengaturan' => $this->data($quiz)]);
    }

    public function update(Request $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        if ($request->filled('kode_akses')) {
            $request->merge(['kode_akses' => mb_strtoupper(trim((string) $request->kode_akses))]);
        }

        $data = $request->validate([
            'kode_akses'         => ['nullable', 'string', 'regex:/^[A-Z0-9]{4,10}$/', Rule::unique('quizzes', 'access_code')->ignore($quiz->id)],
            'buat_kode_otomatis' => 'sometimes|boolean',
            'hapus_kode'         => 'sometimes|boolean',
            'maks_pelanggaran'   => 'sometimes|integer|between:1,20',
        ], [
            'kode_akses.regex'         => 'Kode akses harus 4–10 huruf/angka tanpa spasi.',
            'kode_akses.unique'        => 'Kode akses sudah dipakai kuis lain.',
            'maks_pelanggaran.between' => 'Batas pelanggaran harus antara 1 dan 20.',
        ]);

        if ($request->boolean('hapus_kode')) {
            $quiz->access_code = null;
        } elseif ($request->boolean('buat_kode_otomatis')) {
            $quiz->access_code = $this->kodeBaru();
        } elseif (! empty($data['kode_akses'])) {
            $quiz->access_code = $data['kode_akses'];
        }

        if (isset($data['maks_pelanggaran'])) {
            $quiz->max_violations = $data['maks_pelanggaran'];
        }

        $quiz->save();

        return response()->json(['message' => 'Pengaturan ujian disimpan.', 'pengaturan' => $this->data($quiz)]);
    }

    private function kodeBaru(): string
    {
        do {
            $kode = '';
            for ($i = 0; $i < 6; $i++) {
                $kode .= self::HURUF_KODE[random_int(0, strlen(self::HURUF_KODE) - 1)];
            }
        } while (Quiz::where('access_code', $kode)->exists());

        return $kode;
    }

    private function data(Quiz $quiz): array
    {
        return [
            'kuis_id'          => $quiz->id,
            'kode_akses'       => $quiz->access_code,
            'maks_pelanggaran' => (int) ($quiz->max_violations ?? Quiz::DEFAULT_MAKS_PELANGGARAN),
        ];
    }
}
