<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuatPengguna;
use Tests\TestCase;

class AuditLabelTest extends TestCase
{
    use LazilyRefreshDatabase;
    use BuatPengguna;

    public function test_label_aksi_audit_log_seragam(): void
    {
        $admin = $this->buatUser(['role' => 'admin', 'status' => 'active']);
        foreach (['auto_ban', 'delete_mapel', 'ganti_password', 'aksi_baru_lain'] as $a) {
            AuditLog::record($admin, $a, 'users', $admin->id, '127.0.0.1');
        }
        $this->actingAs($admin, 'web')->get('/admin/audit-log')->assertOk()
            ->assertSee('Banned Otomatis')->assertSee('Hapus Mata Pelajaran')
            ->assertSee('Ganti Password')->assertSee('Aksi Baru Lain')
            ->assertDontSee('>auto_ban<', false)->assertDontSee('>delete_mapel<', false);
    }
}
