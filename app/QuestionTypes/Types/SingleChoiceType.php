<?php

namespace App\QuestionTypes\Types;

use App\Models\Question;
use App\QuestionTypes\Contracts\QuestionTypeInterface;

/**
 * Handler for Single Choice questions
 */
class SingleChoiceType implements QuestionTypeInterface
{
    /**
     * Validate single choice answer format
     */
    public function validate(mixed $answer): bool
    {
        if (!is_array($answer) || !isset($answer['value'])) {
            return false;
        }

        // Answer should be a single option ID (integer or string representing ID)
        $value = $answer['value'];

        return is_numeric($value) || (is_string($value) && is_numeric($value));
    }

    /**
     * Evaluate single choice answer
     */
    public function evaluate(Question $question, mixed $answer): int
    {
        if (!$this->validate($answer)) {
            return 0;
        }

        $selectedOptionId = (int) $answer['value'];

        // Find the selected option
        $selectedOption = $question->options()
            ->where('id', $selectedOptionId)
            ->first();

        if (!$selectedOption) {
            return 0;
        }

        // Check if selected option is correct
        return $selectedOption->is_correct ? $question->marks : 0;
    }

    /**
     * Prepare single choice question data for rendering
     */
    public function renderData(Question $question): array
    {
        return [
            'type' => 'single_choice',
            'question_text' => $question->question_text,
            'image_url' => $question->image_url,
            'video_url' => $question->video_url,
            'marks' => $question->marks,
            'options' => $question->options->map(function ($option) {
                return [
                    'id' => $option->id,
                    'text' => $option->option_text,
                    'image_url' => $option->image_url,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Display name
     */
    public function getDisplayName(): string
    {
        return 'Single Choice';
    }

    /**
     * Single choice doesn't support partial scoring
     */
    public function supportsPartialScoring(): bool
    {
        return false;
    }
}
