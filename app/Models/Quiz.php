<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quiz extends Model
{
    use SoftDeletes;

    protected $table = 'quizzes';

    protected $fillable = [
        'title',
        'description',
        'is_published',
        'total_questions',
        'passing_percentage',
        'show_results_immediately',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'show_results_immediately' => 'boolean',
        'passing_percentage' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get all questions for this quiz
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('order', 'asc');
    }

    /**
     * Get all attempts for this quiz
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    /**
     * Calculate average score for this quiz
     */
    public function getAverageScoreAttribute(): float
    {
        $attempts = $this->attempts()->whereNotNull('submitted_at')->get();

        if ($attempts->isEmpty()) {
            return 0;
        }

        return $attempts->avg('percentage');
    }

    /**
     * Get total attempts count
     */
    public function getTotalAttemptsAttribute(): int
    {
        return $this->attempts()->whereNotNull('submitted_at')->count();
    }
}
