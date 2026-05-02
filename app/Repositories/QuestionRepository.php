<?php

namespace App\Repositories;

use App\Models\Question;
use Illuminate\Database\Eloquent\Collection;

class QuestionRepository
{
    /**
     * Get all questions for a quiz
     */
    public function getByQuiz(int $quizId): Collection
    {
        return Question::where('quiz_id', $quizId)
            ->with('options')
            ->orderBy('order', 'asc')
            ->get();
    }

    /**
     * Get a specific question with options
     */
    public function find(int $id): ?Question
    {
        return Question::with('options')->find($id);
    }

    /**
     * Create a new question
     */
    public function create(array $data): Question
    {
        return Question::create($data);
    }

    /**
     * Update a question
     */
    public function update(Question $question, array $data): bool
    {
        return $question->update($data);
    }

    /**
     * Delete a question
     */
    public function delete(Question $question): bool
    {
        return $question->delete();
    }

    /**
     * Get next question in quiz
     */
    public function getNext(int $quizId, int $currentOrder): ?Question
    {
        return Question::where('quiz_id', $quizId)
            ->where('order', '>', $currentOrder)
            ->orderBy('order', 'asc')
            ->with('options')
            ->first();
    }

    /**
     * Get previous question in quiz
     */
    public function getPrevious(int $quizId, int $currentOrder): ?Question
    {
        return Question::where('quiz_id', $quizId)
            ->where('order', '<', $currentOrder)
            ->orderBy('order', 'desc')
            ->with('options')
            ->first();
    }

    /**
     * Get first question of a quiz
     */
    public function getFirst(int $quizId): ?Question
    {
        return Question::where('quiz_id', $quizId)
            ->orderBy('order', 'asc')
            ->with('options')
            ->first();
    }

    /**
     * Count questions in a quiz
     */
    public function countByQuiz(int $quizId): int
    {
        return Question::where('quiz_id', $quizId)->count();
    }

    /**
     * Get total marks for a quiz
     */
    public function getTotalMarks(int $quizId): int
    {
        return Question::where('quiz_id', $quizId)->sum('marks');
    }
}
