<?php

namespace App\Models;

use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    use HasFactory;

    protected $fillable = ['prompt', 'image_path', 'sort_order', 'points', 'explanation'];

    protected $appends = ['image_url'];
    protected $hidden = ['explanation'];

    protected static function booted(): void
    {
        static::deleting(function (Question $question): void {
            $question->options()->get()->each->deleteImageFile();
        });

        static::deleted(function (Question $question): void {
            if ($question->image_path) {
                Storage::disk('public')->delete($question->image_path);
            }
        });
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path ? Storage::url($this->image_path) : null);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
    }

    public function attemptAnswers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class);
    }

    protected $casts = [
        'points' => 'integer',
    ];
}
