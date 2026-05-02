<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use SoftDeletes;

    protected $table = 'questions';

    protected $fillable = [
        'quiz_id',
        'type',
        'question_text',
        'image_url',
        'video_url',
        'marks',
        'order',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'marks' => 'integer',
        'order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the quiz this question belongs to
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * Get all options for this question
     */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('order', 'asc');
    }

    /**
     * Get all answers for this question
     */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * Get correct option(s) for this question
     */
    public function getCorrectOptionsAttribute()
    {
        return $this->options()->where('is_correct', true)->get();
    }

    /**
     * Check if this question requires options (choice-based questions)
     */
    public function hasOptions(): bool
    {
        return in_array($this->type, ['boolean', 'single_choice', 'multiple_choice']);
    }

    /**
     * Get correct answer for text/number questions
     */
    public function getCorrectAnswerAttribute()
    {
        return $this->metadata['correct_answer'] ?? null;
    }
}
