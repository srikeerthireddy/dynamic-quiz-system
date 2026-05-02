<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\Quiz;
use App\Repositories\AttemptRepository;
use App\Repositories\QuestionRepository;

/**
 * Quiz Attempt Service
 *
 * Manages quiz attempt lifecycle: creation, navigation, answer submission.
 * Handles active attempts and question progression.
 */
class QuizAttemptService
{
    public function __construct(
        private AttemptRepository $attemptRepository,
        private QuestionRepository $questionRepository,
    ) {}

    /**
     * Initiate a new quiz attempt
     */
    public function startAttempt(Quiz $quiz, ?int $userId = null, ?string $userEmail = null): Attempt
    {
        // Check for existing active attempt
        if ($userId) {
            $activeAttempt = $this->attemptRepository->getActiveAttempt($userId, $quiz->id);
            if ($activeAttempt) {
                return $activeAttempt;
            }
        }

        $attempt = $this->attemptRepository->create([
            'quiz_id' => $quiz->id,
            'user_id' => $userId,
            'user_email' => $userEmail,
            'started_at' => now(),
        ]);

        return $attempt;
    }

    /**
     * Get the current (first) question for an attempt
     */
    public function getCurrentQuestion(Attempt $attempt): ?Question
    {
        $firstQuestion = $this->questionRepository->getFirst($attempt->quiz_id);

        if (!$firstQuestion) {
            return null;
        }

        // Check if answer already exists for this question
        $existingAnswer = $attempt->answers()
            ->where('question_id', $firstQuestion->id)
            ->first();

        return $firstQuestion;
    }

    /**
     * Get a specific question for an attempt
     */
    public function getQuestion(Attempt $attempt, int $questionId): ?Question
    {
        $question = $this->questionRepository->find($questionId);

        if (!$question || $question->quiz_id !== $attempt->quiz_id) {
            return null;
        }

        return $question;
    }

    /**
     * Get next question
     */
    public function getNextQuestion(Attempt $attempt, Question $currentQuestion): ?Question
    {
        return $this->questionRepository->getNext($attempt->quiz_id, $currentQuestion->order);
    }

    /**
     * Get previous question
     */
    public function getPreviousQuestion(Attempt $attempt, Question $currentQuestion): ?Question
    {
        return $this->questionRepository->getPrevious($attempt->quiz_id, $currentQuestion->order);
    }

    /**
     * Submit an answer to a question
     */
    public function submitAnswer(Attempt $attempt, int $questionId, array $answer): void
    {
        $question = $this->getQuestion($attempt, $questionId);

        if (!$question) {
            throw new \InvalidArgumentException("Question not found in this quiz");
        }

        // Create or update answer
        $existingAnswer = $attempt->answers()
            ->where('question_id', $questionId)
            ->first();

        if ($existingAnswer) {
            $existingAnswer->update([
                'answer_value' => $answer,
            ]);
        } else {
            $attempt->answers()->create([
                'question_id' => $questionId,
                'answer_value' => $answer,
            ]);
        }
    }

    /**
     * Get all answered questions for an attempt
     */
    public function getAnsweredQuestions(Attempt $attempt)
    {
        return $attempt->answers()
            ->with('question')
            ->get()
            ->pluck('question');
    }

    /**
     * Get unanswered questions for an attempt
     */
    public function getUnansweredQuestions(Attempt $attempt)
    {
        $answeredIds = $attempt->answers()
            ->pluck('question_id')
            ->toArray();

        return $attempt->quiz
            ->questions()
            ->whereNotIn('id', $answeredIds)
            ->orderBy('order', 'asc')
            ->get();
    }

    /**
     * Get completion percentage for an attempt
     */
    public function getCompletionPercentage(Attempt $attempt): float
    {
        $totalQuestions = $this->questionRepository->countByQuiz($attempt->quiz_id);
        $answeredQuestions = $attempt->answers()->count();

        return $totalQuestions > 0 ? ($answeredQuestions / $totalQuestions) * 100 : 0;
    }

    /**
     * Check if attempt is ready to submit
     */
    public function canSubmit(Attempt $attempt): bool
    {
        // All questions must be answered
        $totalQuestions = $this->questionRepository->countByQuiz($attempt->quiz_id);
        $answeredQuestions = $attempt->answers()->count();

        return $answeredQuestions === $totalQuestions && !$attempt->isCompleted();
    }

    /**
     * Get attempt progress
     */
    public function getProgress(Attempt $attempt): array
    {
        $totalQuestions = $this->questionRepository->countByQuiz($attempt->quiz_id);
        $answeredCount = $attempt->answers()->count();
        $completionPercentage = $this->getCompletionPercentage($attempt);

        return [
            'total_questions' => $totalQuestions,
            'answered_questions' => $answeredCount,
            'unanswered_questions' => $totalQuestions - $answeredCount,
            'completion_percentage' => round($completionPercentage, 1),
            'can_submit' => $this->canSubmit($attempt),
            'is_completed' => $attempt->isCompleted(),
        ];
    }

    /**
     * Save attempt progress (auto-save)
     */
    public function saveProgress(Attempt $attempt): void
    {
        // Update attempt last activity
        $attempt->touch();
    }

    /**
     * Abandon an active attempt
     */
    public function abandonAttempt(Attempt $attempt): bool
    {
        if ($attempt->isCompleted()) {
            return false;
        }

        $attempt->delete();

        return true;
    }

    /**
     * Get attempt details for display
     */
    public function getAttemptDetails(Attempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'user_id' => $attempt->user_id,
            'started_at' => $attempt->started_at,
            'submitted_at' => $attempt->submitted_at,
            'total_score' => $attempt->total_score,
            'total_marks' => $attempt->total_marks,
            'percentage' => $attempt->percentage,
            'is_passed' => $attempt->is_passed,
            'time_taken' => $attempt->time_taken_seconds,
            'time_readable' => $attempt->time_readable,
            'performance_level' => $attempt->performance_level,
        ];
    }
}
