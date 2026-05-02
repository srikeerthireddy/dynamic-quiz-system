<?php

namespace App\QuestionTypes\Types;

use App\Models\Question;
use App\QuestionTypes\Contracts\QuestionTypeInterface;

/**
 * Handler for Number Input questions
 */
class NumberType implements QuestionTypeInterface
{
    /**
     * Validate number answer format
     */
    public function validate(mixed $answer): bool
    {
        if (!is_array($answer) || !isset($answer['value'])) {
            return false;
        }

        $value = $answer['value'];

        // Answer should be numeric
        return is_numeric($value);
    }

    /**
     * Evaluate number answer (exact match or within tolerance)
     */
    public function evaluate(Question $question, mixed $answer): int
    {
        if (!$this->validate($answer)) {
            return 0;
        }

        $userAnswer = (float) $answer['value'];

        // Get correct answer from metadata
        $correctAnswer = $question->metadata['correct_answer'] ?? null;

        if ($correctAnswer === null) {
            return 0;
        }

        $correctAnswer = (float) $correctAnswer;

        // Check if user answer is within tolerance (default: exact match)
        $tolerance = isset($question->metadata['tolerance'])
            ? (float) $question->metadata['tolerance']
            : 0;

        if (abs($userAnswer - $correctAnswer) <= $tolerance) {
            return $question->marks;
        }

        return 0;
    }

    /**
     * Prepare number question data for rendering
     */
    public function renderData(Question $question): array
    {
        return [
            'type' => 'number',
            'question_text' => $question->question_text,
            'image_url' => $question->image_url,
            'video_url' => $question->video_url,
            'marks' => $question->marks,
            'placeholder' => $question->metadata['placeholder'] ?? 'Enter a number',
            'step' => $question->metadata['step'] ?? 'any',
            'min' => $question->metadata['min'] ?? null,
            'max' => $question->metadata['max'] ?? null,
        ];
    }

    /**
     * Display name
     */
    public function getDisplayName(): string
    {
        return 'Number Input';
    }

    /**
     * Number questions don't support partial scoring
     */
    public function supportsPartialScoring(): bool
    {
        return false;
    }
}
