<?php

namespace App\Services;

use App\Models\Question;
use App\QuestionTypes\QuestionTypeResolver;

/**
 * Question Service
 *
 * Handles question operations: creation, updating, rendering.
 * Validates question type and delegates to appropriate handler.
 */
class QuestionService
{
    /**
     * Create a question with validation
     */
    public function createQuestion(int $quizId, array $data): Question
    {
        // Validate question type is supported
        if (!QuestionTypeResolver::isSupported($data['type'])) {
            throw new \InvalidArgumentException(
                "Question type '{$data['type']}' is not supported"
            );
        }

        $question = new Question([
            'quiz_id' => $quizId,
            'type' => $data['type'],
            'question_text' => $data['question_text'],
            'image_url' => $data['image_url'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'marks' => $data['marks'] ?? 1,
            'order' => $data['order'] ?? 0,
            'metadata' => $data['metadata'] ?? [],
        ]);

        $question->save();

        return $question;
    }

    /**
     * Update a question
     */
    public function updateQuestion(Question $question, array $data): Question
    {
        // Validate question type if being changed
        if (isset($data['type']) && !QuestionTypeResolver::isSupported($data['type'])) {
            throw new \InvalidArgumentException(
                "Question type '{$data['type']}' is not supported"
            );
        }

        $question->update($data);

        return $question;
    }

    /**
     * Add option to a question
     */
    public function addOption(Question $question, array $optionData): void
    {
        if (!$question->hasOptions()) {
            throw new \InvalidArgumentException(
                "Question type '{$question->type}' does not support options"
            );
        }

        $question->options()->create([
            'option_text' => $optionData['option_text'] ?? null,
            'image_url' => $optionData['image_url'] ?? null,
            'is_correct' => $optionData['is_correct'] ?? false,
            'order' => $optionData['order'] ?? ($question->options()->count() + 1),
        ]);
    }

    /**
     * Get rendered question data for display
     */
    public function renderQuestion(Question $question): array
    {
        $handler = QuestionTypeResolver::resolve($question->type);

        return $handler->renderData($question);
    }

    /**
     * Get all available question types with metadata
     */
    public function getAvailableQuestionTypes(): array
    {
        return QuestionTypeResolver::getAvailableTypes();
    }

    /**
     * Validate question is complete before publishing
     */
    public function validateQuestion(Question $question): array
    {
        $errors = [];

        // Check required fields
        if (empty($question->question_text)) {
            $errors[] = 'Question text is required';
        }

        if ($question->marks <= 0) {
            $errors[] = 'Marks must be greater than 0';
        }

        // Type-specific validation
        if ($question->hasOptions()) {
            $optionCount = $question->options()->count();
            if ($optionCount < 2) {
                $errors[] = 'Question must have at least 2 options';
            }

            $correctCount = $question->options()->where('is_correct', true)->count();
            if ($correctCount === 0) {
                $errors[] = 'Question must have at least one correct option';
            }

            if ($question->type === 'single_choice' && $correctCount > 1) {
                $errors[] = 'Single choice question cannot have multiple correct options';
            }
        } elseif (in_array($question->type, ['number', 'text'])) {
            if (empty($question->metadata['correct_answer'])) {
                $errors[] = 'Correct answer must be specified';
            }
        }

        return $errors;
    }

    /**
     * Reorder questions in a quiz
     */
    public function reorderQuestions(int $quizId, array $questionIds): void
    {
        foreach ($questionIds as $index => $questionId) {
            Question::where('id', $questionId)
                ->where('quiz_id', $quizId)
                ->update(['order' => $index + 1]);
        }
    }

    /**
     * Delete a question
     */
    public function deleteQuestion(Question $question): bool
    {
        return $question->delete();
    }

    /**
     * Get question statistics (across all attempts)
     */
    public function getQuestionStatistics(Question $question): array
    {
        $answers = $question->answers()
            ->with('attempt')
            ->get();

        if ($answers->isEmpty()) {
            return [
                'total_attempts' => 0,
                'correct_attempts' => 0,
                'incorrect_attempts' => 0,
                'success_rate' => 0,
                'average_marks' => 0,
            ];
        }

        $correctCount = $answers->where('is_correct', true)->count();
        $totalCount = $answers->count();

        return [
            'total_attempts' => $totalCount,
            'correct_attempts' => $correctCount,
            'incorrect_attempts' => $totalCount - $correctCount,
            'success_rate' => round(($correctCount / $totalCount) * 100, 2),
            'average_marks' => round($answers->avg('marks_obtained'), 2),
            'average_max_marks' => round($answers->avg('max_marks'), 2),
        ];
    }
}
