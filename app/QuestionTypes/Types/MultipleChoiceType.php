<?php

namespace App\QuestionTypes\Types;

use App\Models\Question;
use App\QuestionTypes\Contracts\QuestionTypeInterface;

/**
 * Handler for Multiple Choice questions with partial scoring support
 */
class MultipleChoiceType implements QuestionTypeInterface
{
    /**
     * Validate multiple choice answer format
     */
    public function validate(mixed $answer): bool
    {
        if (!is_array($answer) || !isset($answer['value'])) {
            return false;
        }

        $value = $answer['value'];

        // Answer should be an array of option IDs
        if (!is_array($value) || empty($value)) {
            return false;
        }

        // All values should be numeric
        return collect($value)->every(fn ($id) => is_numeric($id));
    }

    /**
     * Evaluate multiple choice answer with partial scoring
     */
    public function evaluate(Question $question, mixed $answer): int
    {
        if (!$this->validate($answer)) {
            return 0;
        }

        $selectedOptionIds = array_map('intval', (array) $answer['value']);
        $correctOptionIds = $question->options()
            ->where('is_correct', true)
            ->pluck('id')
            ->toArray();

        // All selected options must be correct (all-or-nothing by default)
        // For partial credit: uncomment the section below
        if ($selectedOptionIds === array_values(array_intersect($selectedOptionIds, $correctOptionIds))
            && count($selectedOptionIds) === count($correctOptionIds)) {
            return $question->marks;
        }

        // Partial credit calculation (optional)
        // $correctCount = count(array_intersect($selectedOptionIds, $correctOptionIds));
        // $totalCorrect = count($correctOptionIds);
        // return ($correctCount / $totalCorrect) * $question->marks;

        return 0;
    }

    /**
     * Prepare multiple choice question data for rendering
     */
    public function renderData(Question $question): array
    {
        return [
            'type' => 'multiple_choice',
            'question_text' => $question->question_text,
            'image_url' => $question->image_url,
            'video_url' => $question->video_url,
            'marks' => $question->marks,
            'hint' => $question->metadata['hint'] ?? null,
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
        return 'Multiple Choice';
    }

    /**
     * Multiple choice CAN support partial scoring
     */
    public function supportsPartialScoring(): bool
    {
        return true;
    }
}
