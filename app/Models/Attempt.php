<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    protected $table = 'attempts';

    protected $fillable = [
        'quiz_id',
        'user_id',
        'user_email',
        'total_score',
        'total_marks',
        'percentage',
        'is_passed',
        'started_at',
        'submitted_at',
        'time_taken_seconds',
    ];

    protected $casts = [
        'total_score' => 'integer',
        'total_marks' => 'integer',
        'percentage' => 'float',
        'is_passed' => 'boolean',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the quiz this attempt belongs to
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * Get the user who made this attempt
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    /**
     * Get all answers for this attempt
     */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * Check if attempt is completed
     */
    public function isCompleted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * Calculate time taken in human-readable format
     */
    public function getTimeReadableAttribute(): string
    {
        if (!$this->time_taken_seconds) {
            return 'Not submitted';
        }

        $hours = floor($this->time_taken_seconds / 3600);
        $minutes = floor(($this->time_taken_seconds % 3600) / 60);
        $seconds = $this->time_taken_seconds % 60;

        if ($hours > 0) {
            return "{$hours}h {$minutes}m {$seconds}s";
        }

        if ($minutes > 0) {
            return "{$minutes}m {$seconds}s";
        }

        return "{$seconds}s";
    }

    /**
     * Get performance level (Excellent, Good, etc.)
     */
    public function getPerformanceLevelAttribute(): string
    {
        if ($this->percentage >= 90) {
            return 'Excellent';
        } elseif ($this->percentage >= 75) {
            return 'Good';
        } elseif ($this->percentage >= 60) {
            return 'Satisfactory';
        } elseif ($this->percentage >= 50) {
            return 'Passing';
        }

        return 'Needs Improvement';
    }
}
