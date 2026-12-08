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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Quiz extends Model
{
    use HasFactory;

    public const DEFAULT_MAKS_PELANGGARAN = 3;

    protected $fillable = [
        'title',
        'description',
        'subject',
        'status',
        'start_at',
        'end_at',
        'duration_minutes',
        'passing_score',
        'shuffle_questions',
        'shuffle_options',
    ];

    protected $appends = ['subject_image_url', 'requires_access_code'];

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
        return $this->belongsToMany(Kelas::class, 'quiz_kelas')->withTimestamps()->orderBy('kelas.nama');
    }

    public function scopeUntukSiswa(Builder $query, User $siswa): Builder
    {
        $kelasId = self::kelasIdSiswa($siswa);

        return $query->where(fn (Builder $q) => $q
            ->whereDoesntHave('kelas')
            ->when($kelasId, fn (Builder $q) => $q->orWhereHas('kelas', fn (Builder $k) => $k->whereKey($kelasId))));
    }

    public function bolehDiikutiOleh(User $siswa): bool
    {
        return self::query()->whereKey($this->id)->untukSiswa($siswa)->exists();
    }

    public static function kelasIdSiswa(User $siswa): ?int
    {
        $id = DB::table('siswa')->where('user_id', $siswa->id)->value('kelas_id');

        return $id ? (int) $id : null;
    }
}
