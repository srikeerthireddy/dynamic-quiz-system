<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    protected $table = 'answers';

    protected $fillable = [
        'attempt_id',
        'question_id',
        'answer_value',
        'marks_obtained',
        'max_marks',
        'is_correct',
        'explanation',
    ];

    protected $casts = [
        'answer_value' => 'array',
        'marks_obtained' => 'integer',
        'max_marks' => 'integer',
        'is_correct' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the attempt this answer belongs to
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    /**
     * Get the question this answer belongs to
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Get accuracy percentage (marks_obtained / max_marks * 100)
     */
    public function getAccuracyPercentageAttribute(): float
    {
        if ($this->max_marks == 0) {
            return 0;
        }

        return ($this->marks_obtained / $this->max_marks) * 100;
    }

    /**
     * Format answer value for display
     */
    public function getFormattedAnswerAttribute(): string
    {
        $question = $this->question;

        return match ($question->type) {
            'boolean' => $this->answer_value['value'] ? 'True' : 'False',
            'single_choice', 'multiple_choice' => $this->formatChoiceAnswer(),
            'number' => (string) $this->answer_value['value'],
            'text' => $this->answer_value['value'],
            default => 'N/A',
        };
    }

    /**
     * Format choice-based answers
     */
    private function formatChoiceAnswer(): string
    {
        $optionIds = (array) $this->answer_value['value'];
        $options = Option::whereIn('id', $optionIds)->pluck('option_text')->toArray();

        return implode(', ', $options);
    }
}
