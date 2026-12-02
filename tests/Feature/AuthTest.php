<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guru_receives_200_and_user_from_me_endpoint(): void
    {
        $guru = User::factory()->guru()->create();
        Sanctum::actingAs($guru);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $guru->id)
            ->assertJsonPath('user.role', 'guru');
    }

    public function test_siswa_receives_200_from_me_endpoint(): void
    {
        $siswa = User::factory()->create();
        Sanctum::actingAs($siswa);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $siswa->id);
    }

    public function test_guest_receives_401_from_me_endpoint(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }
}
