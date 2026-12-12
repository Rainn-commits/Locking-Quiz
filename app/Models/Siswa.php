<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Siswa extends Model
{
     protected $table = 'siswa'; // wajib, tanpa ini Laravel mencari tabel "siswas"

    protected $fillable = [
        'user_id',
        'nama_lengkap',
        'nis',
        'jurusan_id',
        'tingkat_id',
        'kelas_id',
        'langkah',
        'biodata_lengkap',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'biodata_lengkap' => 'boolean',
            'selesai_at'      => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
