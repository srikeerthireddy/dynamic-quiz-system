<?php

namespace App\QuestionTypes\Types;

use App\Models\Question;
use App\QuestionTypes\Contracts\QuestionTypeInterface;

/**
 * Handler for Text Input questions
 */
class TextType implements QuestionTypeInterface
{
    /**
     * Validate text answer format
     */
    public function validate(mixed $answer): bool
    {
        if (!is_array($answer) || !isset($answer['value'])) {
            return false;
        }

        $value = $answer['value'];

        // Answer should be a non-empty string
        return is_string($value) && !empty(trim($value));
    }

    /**
     * Evaluate text answer (case-insensitive exact match or keywords)
     */
    public function evaluate(Question $question, mixed $answer): int
    {
        if (!$this->validate($answer)) {
            return 0;
        }

        $userAnswer = trim(strtolower($answer['value']));

        // Get correct answer from metadata
        $correctAnswer = $question->metadata['correct_answer'] ?? null;

        if ($correctAnswer === null) {
            return 0;
        }

        $correctAnswer = trim(strtolower($correctAnswer));

        // Check for exact match (case-insensitive)
        if ($userAnswer === $correctAnswer) {
            return $question->marks;
        }

        // Check if answer is acceptable (comma-separated alternatives)
        if (isset($question->metadata['acceptable_answers'])) {
            $acceptableAnswers = array_map(
                fn ($ans) => trim(strtolower($ans)),
                explode(',', $question->metadata['acceptable_answers'])
            );

            if (in_array($userAnswer, $acceptableAnswers)) {
                return $question->marks;
            }
        }

        // Check keyword matching (if enabled)
        if (isset($question->metadata['match_keywords']) && $question->metadata['match_keywords']) {
            $keywords = array_map(
                fn ($kw) => trim(strtolower($kw)),
                explode(',', $question->metadata['keywords'] ?? '')
            );

            $matchCount = 0;
            foreach ($keywords as $keyword) {
                if (strpos($userAnswer, $keyword) !== false) {
                    $matchCount++;
                }
            }

            if ($matchCount > 0) {
                // Award partial credit based on keyword matches
                $partialCredit = ($matchCount / count($keywords)) * $question->marks;
                return (int) ceil($partialCredit);
            }
        }

        return 0;
    }

    /**
     * Prepare text question data for rendering
     */
    public function renderData(Question $question): array
    {
        return [
            'type' => 'text',
            'question_text' => $question->question_text,
            'image_url' => $question->image_url,
            'video_url' => $question->video_url,
            'marks' => $question->marks,
            'placeholder' => $question->metadata['placeholder'] ?? 'Enter your answer',
            'input_type' => $question->metadata['input_type'] ?? 'text',
            'max_length' => $question->metadata['max_length'] ?? null,
            'rows' => $question->metadata['rows'] ?? 1, // For textarea
        ];
    }

    /**
     * Display name
     */
    public function getDisplayName(): string
    {
        return 'Text Input';
    }

    /**
     * Text questions can support partial scoring via keyword matching
     */
    public function supportsPartialScoring(): bool
    {
        return true;
    }
}
