<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TanggalIndonesiaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_tanggal_dan_waktu_memakai_bahasa_indonesia(): void
    {
        $tgl = Carbon::create(2026, 12, 10, 9, 30);

        $this->assertSame('Kamis, 10 Desember 2026', $tgl->translatedFormat('l, j F Y'));
        $this->assertSame('10 Des 2026', $tgl->translatedFormat('d M Y'));
        $this->assertSame('6 hari yang lalu', now()->subDays(6)->diffForHumans());
        $this->assertStringContainsString('jam yang lalu', now()->subHours(14)->diffForHumans());
    }
}
