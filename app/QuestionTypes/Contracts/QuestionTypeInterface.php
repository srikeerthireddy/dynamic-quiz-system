<?php

namespace App\QuestionTypes\Contracts;

use App\Models\Question;

/**
 * Contract for all question type handlers
 *
 * This interface defines the strategy pattern for handling different question types.
 * Each question type (Boolean, SingleChoice, etc.) must implement these methods.
 */
interface QuestionTypeInterface
{
    /**
     * Validate if the provided answer is in correct format for this question type
     *
     * @param mixed $answer The user's answer to validate
     * @return bool True if answer is valid, false otherwise
     */
    public function validate(mixed $answer): bool;

    /**
     * Evaluate the answer and calculate marks obtained
     *
     * @param Question $question The question being answered
     * @param mixed $answer The user's answer
     * @return int Marks obtained (0 or full marks typically)
     */
    public function evaluate(Question $question, mixed $answer): int;

    /**
     * Prepare question data for rendering in views
     *
     * @param Question $question The question to render
     * @return array Data ready for view rendering
     */
    public function renderData(Question $question): array;

    /**
     * Get the human-readable name of this question type
     *
     * @return string Display name
     */
    public function getDisplayName(): string;

    /**
     * Check partial scoring capability (for multiple choice, partial credit, etc.)
     *
     * @return bool True if this type supports partial scoring
     */
    public function supportsPartialScoring(): bool;
}
