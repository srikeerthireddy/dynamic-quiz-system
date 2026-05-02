<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Option extends Model
{
    use SoftDeletes;

    protected $table = 'options';

    protected $fillable = [
        'question_id',
        'option_text',
        'image_url',
        'is_correct',
        'order',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the question this option belongs to
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Check if this option has both text and image
     */
    public function hasBothTextAndImage(): bool
    {
        return !empty($this->option_text) && !empty($this->image_url);
    }

    /**
     * Check if this option is image-only
     */
    public function isImageOnly(): bool
    {
        return empty($this->option_text) && !empty($this->image_url);
    }

    /**
     * Check if this option is text-only
     */
    public function isTextOnly(): bool
    {
        return !empty($this->option_text) && empty($this->image_url);
    }
}
