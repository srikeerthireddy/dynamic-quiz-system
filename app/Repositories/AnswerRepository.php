<?php

namespace App\Repositories;

use App\Models\Answer;

class AnswerRepository
{
    /**
     * Get all answers for an attempt
     */
    public function getByAttempt(int $attemptId)
    {
        return Answer::where('attempt_id', $attemptId)
            ->with('question')
            ->get();
    }

    /**
     * Find an answer by ID
     */
    public function find(int $id): ?Answer
    {
        return Answer::with(['question', 'attempt'])->find($id);
    }

    /**
     * Create a new answer
     */
    public function create(array $data): Answer
    {
        return Answer::create($data);
    }

    /**
     * Update an answer
     */
    public function update(Answer $answer, array $data): bool
    {
        return $answer->update($data);
    }

    /**
     * Get answer for a specific attempt and question
     */
    public function getForAttemptAndQuestion(int $attemptId, int $questionId): ?Answer
    {
        return Answer::where('attempt_id', $attemptId)
            ->where('question_id', $questionId)
            ->first();
    }

    /**
     * Get all answers for a question across all attempts
     */
    public function getByQuestion(int $questionId)
    {
        return Answer::where('question_id', $questionId)
            ->with('attempt')
            ->get();
    }

    /**
     * Calculate average score for a question
     */
    public function getAverageScore(int $questionId): float
    {
        return Answer::where('question_id', $questionId)->avg('marks_obtained') ?? 0;
    }

    /**
     * Calculate correct answer rate for a question
     */
    public function getCorrectAnswerRate(int $questionId): float
    {
        $total = Answer::where('question_id', $questionId)->count();

        if ($total === 0) {
            return 0;
        }

        $correct = Answer::where('question_id', $questionId)
            ->where('is_correct', true)
            ->count();

        return ($correct / $total) * 100;
    }
}
