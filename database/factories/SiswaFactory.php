<?php

namespace Database\Factories;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SiswaFactory extends Factory
{
    protected $model = Siswa::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'siswa']),
            'nama_lengkap' => fake()->name(),
            'nis' => (string) fake()->unique()->numerify('##########'),
            'langkah' => 0,
            'biodata_lengkap' => false,
        ];
    }

    public function diKelas(\App\Models\Kelas $kelas): static
    {
        return $this->state(fn () => [
            'kelas_id' => $kelas->id,
            'jurusan_id' => $kelas->jurusan_id,
            'tingkat_id' => $kelas->tingkat_id,
        ]);
    }

    public function biodataLengkap(): static
    {
        return $this->state(fn () => [
            'langkah' => Siswa::TOTAL_LANGKAH,
            'biodata_lengkap' => true,
            'selesai_at' => now(),
        ]);
    }
}
