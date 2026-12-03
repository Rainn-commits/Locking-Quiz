<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(BiodataSeeder::class);
        $this->call(GuruSeeder::class);
        $this->call(SubjectSeeder::class);

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'siswa23051010'],
        );

        User::updateOrCreate(
            ['email' => 'admin@lockingquiz.test'],
            ['name' => 'Administrator', 'password' => 'admin23051010', 'role' => 'admin', 'status' => 'active'],
        );

        User::updateOrCreate(
            ['email' => 'guru@lockingquiz.test'],
            ['name' => 'Guru Contoh', 'password' => 'guru23051010', 'role' => 'guru', 'status' => 'active'],
        );

        User::updateOrCreate(
            ['email' => 'siswa@lockingquiz.test'],
            [
                'name' => 'Siswa Contoh',
                'password' => 'siswa23051010',
                'role' => 'siswa',
                'status' => 'active',
                'is_banned' => true,
                'banned_at' => now(),
                'jumlah_pelanggaran' => 3,
            ],
        );
    }
}
