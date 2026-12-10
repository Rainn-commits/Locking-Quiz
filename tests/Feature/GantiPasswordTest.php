<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuatPengguna;
use Tests\TestCase;

class GantiPasswordTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;

    /** @return array<int, array{0: string, 1: string}> */
    public static function panel(): array
    {
        return [['guru', 'guru'], ['admin', 'admin']];
    }

    private function akun(string $role): User
    {
        return $role === 'guru'
            ? $this->buatGuru(['status' => 'active', 'password' => 'lama12345'])
            : $this->buatUser(['role' => 'admin', 'status' => 'active', 'password' => 'lama12345']);
    }

    public function test_guru_dan_admin_bisa_ganti_password_sendiri(): void
    {
        foreach (self::panel() as [$role, $panel]) {
            $user = $this->akun($role);
            $user->createToken('postman');
            $this->actingAs($user, 'web');

            $this->get("/$panel")->assertOk()->assertSee('Akun saya')->assertDontSee('btn btn-ghost btn-sm" style="margin-bottom:8px', false);
            $this->get("/$panel/akun/password")->assertOk()->assertSee('Password lama');

            $this->put("/$panel/akun/password", ['password_lama' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
                ->assertSessionHasErrors('password_lama');
            $this->put("/$panel/akun/password", ['password_lama' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'beda12345'])
                ->assertSessionHasErrors('password');
            $this->put("/$panel/akun/password", ['password_lama' => 'lama12345', 'password' => 'pendek1', 'password_confirmation' => 'pendek1'])
                ->assertSessionHasErrors('password');
            $this->put("/$panel/akun/password", ['password_lama' => 'lama12345', 'password' => 'lama12345', 'password_confirmation' => 'lama12345'])
                ->assertSessionHasErrors('password');

            $this->put("/$panel/akun/password", ['password_lama' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
                ->assertRedirect("/$panel/akun/password")->assertSessionHas('success');

            $user->refresh();
            $this->assertTrue(Hash::check('baru12345', $user->password));
            $this->assertSame(0, $user->tokens()->count(), 'token API lama harus dicabut');
            $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'ganti_password']);

            $this->get("/$panel")->assertOk(); // tetap login di perangkat ini
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_tamu_tidak_bisa_membuka_halaman_ganti_password(): void
    {
        $this->get('/guru/akun/password')->assertRedirect();
        $this->get('/admin/akun/password')->assertRedirect();
        $this->put('/guru/akun/password', [])->assertRedirect();
    }
}
