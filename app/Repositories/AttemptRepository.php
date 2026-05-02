<?php

namespace App\Repositories;

use App\Models\Attempt;

class AttemptRepository
{
    /**
     * Get all attempts for a quiz
     */
    public function getByQuiz(int $quizId, int $perPage = 15)
    {
        return Attempt::where('quiz_id', $quizId)
            ->with(['user', 'answers'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Get all attempts by a user
     */
    public function getByUser(int $userId, int $perPage = 15)
    {
        return Attempt::where('user_id', $userId)
            ->with('quiz')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Find an attempt by ID
     */
    public function find(int $id): ?Attempt
    {
        return Attempt::with(['quiz', 'answers.question'])->find($id);
    }

    /**
     * Create a new attempt
     */
    public function create(array $data): Attempt
    {
        return Attempt::create($data);
    }

    /**
     * Update an attempt
     */
    public function update(Attempt $attempt, array $data): bool
    {
        return $attempt->update($data);
    }

    /**
     * Get active (not submitted) attempt for user and quiz
     */
    public function getActiveAttempt(int $userId, int $quizId): ?Attempt
    {
        return Attempt::where('user_id', $userId)
            ->where('quiz_id', $quizId)
            ->whereNull('submitted_at')
            ->with('answers')
            ->first();
    }

    /**
     * Get submitted attempts for user and quiz
     */
    public function getSubmittedAttempts(int $userId, int $quizId)
    {
        return Attempt::where('user_id', $userId)
            ->where('quiz_id', $quizId)
            ->whereNotNull('submitted_at')
            ->orderBy('submitted_at', 'desc')
            ->get();
    }

    /**
     * Get completed attempts count for a quiz
     */
    public function getCompletedCount(int $quizId): int
    {
        return Attempt::where('quiz_id', $quizId)
            ->whereNotNull('submitted_at')
            ->count();
    }

    /**
     * Get pass rate for a quiz
     */
    public function getPassRate(int $quizId): float
    {
        $completed = $this->getCompletedCount($quizId);

        if ($completed === 0) {
            return 0;
        }

        $passed = Attempt::where('quiz_id', $quizId)
            ->where('is_passed', true)
            ->whereNotNull('submitted_at')
            ->count();

        return ($passed / $completed) * 100;
    }
}
