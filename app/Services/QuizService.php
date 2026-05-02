<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\Question;
use App\Models\Attempt;
use App\Repositories\QuizRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\AttemptRepository;

/**
 * Quiz Service
 *
 * Handles quiz lifecycle management: creation, question management, attempt initiation.
 * Orchestrates repositories and delegates evaluation to EvaluationService.
 */
class QuizService
{
    public function __construct(
        private QuizRepository $quizRepository,
        private QuestionRepository $questionRepository,
        private AttemptRepository $attemptRepository,
    ) {}

    /**
     * Create a new quiz
     */
    public function createQuiz(array $data): Quiz
    {
        $quiz = $this->quizRepository->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'passing_percentage' => $data['passing_percentage'] ?? 50,
            'show_results_immediately' => $data['show_results_immediately'] ?? true,
            'is_published' => false,
        ]);

        return $quiz;
    }

    /**
     * Add a question to a quiz
     */
    public function addQuestion(int $quizId, array $questionData): Question
    {
        $quiz = $this->quizRepository->find($quizId);

        if (!$quiz) {
            throw new \InvalidArgumentException("Quiz not found");
        }

        $question = $this->questionRepository->create([
            'quiz_id' => $quizId,
            'type' => $questionData['type'],
            'question_text' => $questionData['question_text'],
            'image_url' => $questionData['image_url'] ?? null,
            'video_url' => $questionData['video_url'] ?? null,
            'marks' => $questionData['marks'] ?? 1,
            'order' => $this->questionRepository->countByQuiz($quizId) + 1,
            'metadata' => $questionData['metadata'] ?? [],
        ]);

        return $question;
    }

    /**
     * Update a quiz
     */
    public function updateQuiz(int $quizId, array $data): Quiz
    {
        $quiz = $this->quizRepository->find($quizId);

        if (!$quiz) {
            throw new \InvalidArgumentException("Quiz not found");
        }

        $this->quizRepository->update($quiz, $data);

        return $this->quizRepository->find($quizId);
    }

    /**
     * Publish a quiz (mark as available for attempts)
     */
    public function publishQuiz(int $quizId): Quiz
    {
        $quiz = $this->quizRepository->find($quizId);

        if (!$quiz) {
            throw new \InvalidArgumentException("Quiz not found");
        }

        if ($this->questionRepository->countByQuiz($quizId) === 0) {
            throw new \InvalidArgumentException("Cannot publish quiz with no questions");
        }

        $this->quizRepository->update($quiz, [
            'is_published' => true,
            'total_questions' => $this->questionRepository->countByQuiz($quizId),
        ]);

        return $this->quizRepository->find($quizId);
    }

    /**
     * Unpublish a quiz
     */
    public function unpublishQuiz(int $quizId): Quiz
    {
        $quiz = $this->quizRepository->find($quizId);

        if (!$quiz) {
            throw new \InvalidArgumentException("Quiz not found");
        }

        $this->quizRepository->update($quiz, ['is_published' => false]);

        return $this->quizRepository->find($quizId);
    }

    /**
     * Get quiz details with all questions
     */
    public function getQuizDetails(int $quizId): ?Quiz
    {
        return $this->quizRepository->getWithRelations($quizId);
    }

    /**
     * Get all quizzes
     */
    public function getAllQuizzes(int $perPage = 15)
    {
        return $this->quizRepository->all($perPage);
    }

    /**
     * Get published quizzes only
     */
    public function getPublishedQuizzes(int $perPage = 15)
    {
        return $this->quizRepository->getPublished($perPage);
    }

    /**
     * Delete a quiz
     */
    public function deleteQuiz(int $quizId): bool
    {
        $quiz = $this->quizRepository->find($quizId);

        if (!$quiz) {
            throw new \InvalidArgumentException("Quiz not found");
        }

        return $this->quizRepository->delete($quiz);
    }

    /**
     * Get quiz statistics
     */
    public function getQuizStatistics(int $quizId): array
    {
        return $this->quizRepository->getStatistics($quizId);
    }

    /**
     * Duplicate a quiz
     */
    public function duplicateQuiz(int $quizId): Quiz
    {
        $originalQuiz = $this->quizRepository->getWithRelations($quizId);

        if (!$originalQuiz) {
            throw new \InvalidArgumentException("Quiz not found");
        }

        // Create new quiz with duplicated data
        $newQuiz = $this->createQuiz([
            'title' => $originalQuiz->title . ' (Copy)',
            'description' => $originalQuiz->description,
            'passing_percentage' => $originalQuiz->passing_percentage,
            'show_results_immediately' => $originalQuiz->show_results_immediately,
        ]);

        // Duplicate questions and options
        foreach ($originalQuiz->questions as $question) {
            $newQuestion = $this->questionRepository->create([
                'quiz_id' => $newQuiz->id,
                'type' => $question->type,
                'question_text' => $question->question_text,
                'image_url' => $question->image_url,
                'video_url' => $question->video_url,
                'marks' => $question->marks,
                'order' => $question->order,
                'metadata' => $question->metadata,
            ]);

            // Duplicate options
            foreach ($question->options as $option) {
                $newQuestion->options()->create([
                    'option_text' => $option->option_text,
                    'image_url' => $option->image_url,
                    'is_correct' => $option->is_correct,
                    'order' => $option->order,
                ]);
            }
        }

        return $newQuiz;
    }
}
