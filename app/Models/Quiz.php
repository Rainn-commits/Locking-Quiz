<?php

namespace App\Models;

use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
}
