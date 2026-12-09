<?php

namespace Tests\Concerns;

use App\Models\User;

trait BuatPengguna
{
    protected function buatGuru(array $atribut = []): User
    {
        /** @var User $guru */
        $guru = User::factory()->guru()->create($atribut);

        return $guru;
    }

    protected function buatUser(array $atribut = []): User
    {
        /** @var User $user */
        $user = User::factory()->create($atribut);

        return $user;
    }
}
