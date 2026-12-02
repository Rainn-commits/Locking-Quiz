<?php

namespace App\Models;

use Database\Factories\QuestionOptionFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class QuestionOption extends Model
{
    /** @use HasFactory<QuestionOptionFactory> */
    use HasFactory;

    protected $fillable = ['option_text', 'image_path', 'is_correct', 'sort_order'];

    protected $appends = ['image_url'];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleted(function (QuestionOption $option): void {
            $option->deleteImageFile();
        });
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path ? Storage::url($this->image_path) : null);
    }

    /** Hapus file gambar dari storage (kolom image_path tidak diubah). */
    public function deleteImageFile(): void
    {
        if ($this->image_path) {
            Storage::disk('public')->delete($this->image_path);
        }
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
