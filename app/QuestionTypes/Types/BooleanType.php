<?php

namespace App\QuestionTypes\Types;

use App\Models\Question;
use App\QuestionTypes\Contracts\QuestionTypeInterface;

/**
 * Handler for Boolean (True/False, Yes/No) questions
 */
class BooleanType implements QuestionTypeInterface
{
    /**
     * Validate boolean answer format
     */
    public function validate(mixed $answer): bool
    {
        if (!is_array($answer) || !isset($answer['value'])) {
            return false;
        }

        return is_bool($answer['value']) || in_array($answer['value'], [0, 1, '0', '1', 'true', 'false']);
    }

    /**
     * Evaluate boolean answer
     */
    public function evaluate(Question $question, mixed $answer): int
    {
        if (!$this->validate($answer)) {
            return 0;
        }

        // Convert answer to boolean, tolerate different input types
        $userAnswer = filter_var($answer['value'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($userAnswer === null) {
            $userAnswer = (bool) $answer['value'];
        }

        // Get correct answer from metadata or first option marked as correct
        $correctAnswer = $question->metadata['correct_answer'] ?? null;

        if ($correctAnswer === null && $question->hasOptions()) {
            $correctOption = $question->options()->where('is_correct', true)->first();
            $correctAnswer = $correctOption ? (bool) $correctOption->id : null;
        }

        // If correct answer is still null, look in metadata or use option ID
        if ($correctAnswer === null) {
            return 0;
        }

        $correctAnswer = filter_var($correctAnswer, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($correctAnswer === null) {
            $correctAnswer = (bool) ($question->metadata['correct_answer'] ?? $correctAnswer);
        }

        return $userAnswer === $correctAnswer ? $question->marks : 0;
    }

    /**
     * Prepare boolean question data for rendering
     */
    public function renderData(Question $question): array
    {
        return [
            'type' => 'boolean',
            'question_text' => $question->question_text,
            'image_url' => $question->image_url,
            'video_url' => $question->video_url,
            'marks' => $question->marks,
            'options' => $question->options->map(function ($option) {
                return [
                    'id' => $option->id,
                    'text' => $option->option_text,
                    'image_url' => $option->image_url,
                    'is_correct' => $option->is_correct,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Display name
     */
    public function getDisplayName(): string
    {
        return 'True/False';
    }

    /**
     * Boolean questions don't support partial scoring
     */
    public function supportsPartialScoring(): bool
    {
        return false;
    }
}
