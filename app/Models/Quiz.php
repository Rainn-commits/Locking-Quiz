<?php

namespace App\Models;

use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Quiz extends Model
{
    use HasFactory;

    public const DEFAULT_MAKS_PELANGGARAN = 3;

    protected $fillable = [
        'title',
        'description',
        'image_path',
        'subject',
        'status',
        'start_at',
        'end_at',
        'duration_minutes',
        'passing_score',
        'shuffle_questions',
        'shuffle_options',
    ];

    protected $appends = ['subject_image_url', 'image_url', 'requires_access_code'];

    protected $hidden = ['access_code'];

    protected $attributes = [
        'passing_score' => 70,
    ];

    protected function casts(): array
    {
        return [
            'passing_score' => 'integer',
            'max_violations' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Quiz $quiz): void {
            if ($quiz->image_path) {
                Storage::disk('public')->delete($quiz->image_path);
            }

            $quiz->questions()->with('options')->get()->each(function (Question $question): void {
                if ($question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }

                $question->options->each->deleteImageFile();
            });
        });
    }

    protected function requiresAccessCode(): Attribute
    {
        return Attribute::get(fn (): bool => filled($this->access_code));
    }

    protected function subjectImageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => Subject::imageUrlFor($this->subject));
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path
            ? Storage::disk('public')-> url($this->image_path)
            : null);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'quiz_kelas')
            ->withPivot(['start_at', 'end_at'])
            ->withTimestamps()
            ->orderBy('kelas.nama');
    }

    public function scopeUntukSiswa(Builder $query, User $siswa): Builder
    {
        $kelasId = self::kelasIdSiswa($siswa);

        if (! $kelasId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('kelas', fn (Builder $k) => $k->whereKey($kelasId));
    }

    public function scopeDalamJadwalUntukSiswa(Builder $query, User $siswa, ?Carbon $sekarang = null): Builder
    {
        $kelasId = self::kelasIdSiswa($siswa);
        $now = $sekarang ?? Carbon::now();

        if (! $kelasId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('kelas', function (Builder $k) use ($kelasId, $now) {
            $k->whereKey($kelasId)->where(function (Builder $w) use ($now) {
                $w->where(function (Builder $khusus) use ($now) {
                    $khusus->where(fn ($x) => $x->whereNotNull('quiz_kelas.start_at')->orWhereNotNull('quiz_kelas.end_at'))
                        ->where(fn ($x) => $x->whereNull('quiz_kelas.start_at')->orWhere('quiz_kelas.start_at', '<=', $now))
                        ->where(fn ($x) => $x->whereNull('quiz_kelas.end_at')->orWhere('quiz_kelas.end_at', '>=', $now));
                })
                ->orWhere(function (Builder $umum) use ($now) {
                    $umum->whereNull('quiz_kelas.start_at')->whereNull('quiz_kelas.end_at')
                        ->where(fn ($x) => $x->whereNull('quizzes.start_at')->orWhere('quizzes.start_at', '<=', $now))
                        ->where(fn ($x) => $x->whereNull('quizzes.end_at')->orWhere('quizzes.end_at', '>=', $now));
                });
            });
        });
    }

    public function bolehDiikutiOleh(User $siswa): bool
    {
        return self::query()->whereKey($this->id)->untukSiswa($siswa)->exists();
    }

    public function bisaDikerjakanSekarangOleh(User $siswa): bool
    {
        return $this->status === 'published'
            && self::query()->whereKey($this->id)->dalamJadwalUntukSiswa($siswa)->exists();
    }

    /**
     * @return array{start_at: ?Carbon, end_at: ?Carbon, khusus: bool}
     */
    public function jadwalUntukKelas(?int $kelasId): array
    {
        $kelas = $kelasId
            ? ($this->relationLoaded('kelas') ? $this->kelas->firstWhere('id', $kelasId) : $this->kelas()->whereKey($kelasId)->first())
            : null;

        $pivot = $kelas?->pivot;

        if ($pivot && ($pivot->start_at || $pivot->end_at)) {
            return [
                'start_at' => $pivot->start_at ? Carbon::parse($pivot->start_at) : null,
                'end_at'   => $pivot->end_at ? Carbon::parse($pivot->end_at) : null,
                'khusus'   => true,
            ];
        }

        return [
            'start_at' => $this->start_at ? Carbon::parse($this->start_at) : null,
            'end_at'   => $this->end_at ? Carbon::parse($this->end_at) : null,
            'khusus'   => false,
        ];
    }

    public function punyaJadwalPerKelas(): bool
    {
        return $this->kelas->contains(fn ($k) => $k->pivot?->start_at || $k->pivot?->end_at);
    }

    public static function kelasIdSiswa(User $siswa): ?int
    {
        $id = DB::table('siswa')->where('user_id', $siswa->id)->value('kelas_id');

        return $id ? (int) $id : null;
    }

    public function pembahasanTerbukaUntuk(User $siswa): bool
    {
        $akhir = $this->jadwalUntukKelas(self::kelasIdSiswa($siswa))['end_at'];

        // Kuis tanpa batas akhir: pembahasan terbuka begitu attempt dikumpulkan.
        return $akhir === null || $akhir->isPast();
    }
}
