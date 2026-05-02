<?php

namespace App\Repositories;

use App\Models\Quiz;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as PaginationLengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;
use Throwable;

class QuizRepository
{
    /**
     * Get all quizzes (with pagination option)
     */
    public function all(int $perPage = 15): LengthAwarePaginator
    {
        try {
            return Quiz::paginate($perPage);
        } catch (Throwable $e) {
            return $this->emptyPaginator($perPage);
        }
    }

    /**
     * Get all published quizzes
     */
    public function getPublished(int $perPage = 15): LengthAwarePaginator
    {
        try {
            return Quiz::where('is_published', true)
                ->paginate($perPage);
        } catch (Throwable $e) {
            return $this->emptyPaginator($perPage);
        }
    }

    /**
     * Find a quiz by ID
     */
    public function find(int $id): ?Quiz
    {
        try {
            return Quiz::with(['questions.options', 'questions.answers'])->find($id);
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Create a new quiz
     */
    public function create(array $data): Quiz
    {
        return Quiz::create($data);
    }

    /**
     * Update a quiz
     */
    public function update(Quiz $quiz, array $data): bool
    {
        return $quiz->update($data);
    }

    /**
     * Delete a quiz
     */
    public function delete(Quiz $quiz): bool
    {
        return $quiz->delete();
    }

    /**
     * Get quiz with all relations
     */
    public function getWithRelations(int $id): ?Quiz
    {
        try {
            return Quiz::with([
                'questions' => function ($query) {
                    $query->orderBy('order', 'asc')
                        ->with(['options' => function ($query) {
                            $query->orderBy('order', 'asc');
                        }]);
                },
                'attempts',
            ])->find($id);
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Get quiz statistics
     */
    public function getStatistics(int $id): array
    {
        $quiz = $this->find($id);

        if (!$quiz) {
            return [];
        }

        try {
            $completedAttempts = $quiz->attempts()
                ->whereNotNull('submitted_at')
                ->get();
        } catch (Throwable $e) {
            return [];
        }

        return [
            'total_attempts' => $quiz->attempts()->count(),
            'completed_attempts' => $completedAttempts->count(),
            'average_score' => $completedAttempts->avg('percentage') ?? 0,
            'pass_rate' => $completedAttempts->count() > 0
                ? ($completedAttempts->where('is_passed', true)->count() / $completedAttempts->count() * 100)
                : 0,
        ];
    }

    /**
     * Create an empty paginator so the UI can render without a database driver.
     */
    private function emptyPaginator(int $perPage): LengthAwarePaginator
    {
        return new PaginationLengthAwarePaginator(
            new SupportCollection(),
            0,
            $perPage,
            1,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }
}
