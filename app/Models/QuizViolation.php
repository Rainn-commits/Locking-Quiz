<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizViolation extends Model
{
    public const UPDATED_AT = null;

    public const JENIS = [
        'keluar_aplikasi' => 'Keluar dari aplikasi',
        'pindah_aplikasi' => 'Pindah ke aplikasi lain',
        'split_screen'    => 'Membuka layar terbagi',
        'screenshot'      => 'Mengambil screenshot',
        'rekam_layar'     => 'Merekam layar',
        'notifikasi'      => 'Membuka notifikasi',
        'lainnya'         => 'Pelanggaran lain',
        'overlay'         => 'Aplikasi lain menutupi layar',
    ];

    protected $fillable = [
        'quiz_attempt_id',
        'user_id',
        'type',
        'detail',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
