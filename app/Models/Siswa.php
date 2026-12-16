<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    use HasFactory;

    protected $table = 'siswa';

    public const TOTAL_LANGKAH = 5;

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
            'langkah' => 'integer',
            'biodata_lengkap' => 'boolean',
            'selesai_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function tingkat(): BelongsTo
    {
        return $this->belongsTo(TingkatKelas::class, 'tingkat_id');
    }

    

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'user_id', 'user_id');
    }

    public function kuisTersedia(): Builder
    {
        return Quiz::query()->whereHas('kelas', fn (Builder $k) => $k->whereKey($this->kelas_id ?? 0));
    }

    public function persenBiodata(): int
    {
        return (int) round(min($this->langkah, self::TOTAL_LANGKAH) / self::TOTAL_LANGKAH * 100);
    }

    public function scopeBiodataLengkap(Builder $query): Builder
    {
        return $query->where('biodata_lengkap', true);
    }

    public function scopeDiKelas(Builder $query, int $kelasId): Builder
    {
        return $query->where('kelas_id', $kelasId);
    }
}
