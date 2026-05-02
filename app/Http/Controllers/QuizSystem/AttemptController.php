<?php

namespace App\Http\Controllers\QuizSystem;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Attempt;
use App\Services\QuizAttemptService;
use App\Services\EvaluationService;
use App\Repositories\AttemptRepository;
use Illuminate\Http\Request;

/**
 * Attempt Controller
 *
 * Handles quiz attempt lifecycle: initiation, answer submission, completion.
 * Manages question navigation and submission flow.
 */
class AttemptController extends Controller
{
    public function __construct(
        private QuizAttemptService $attemptService,
        private EvaluationService $evaluationService,
        private AttemptRepository $attemptRepository,
    ) {}

    /**
     * Start a new quiz attempt
     */
    public function start(int $quizId)
    {
        $quiz = Quiz::with('questions')->findOrFail($quizId);

        if (!$quiz->is_published) {
            abort(403, 'This quiz is not yet published');
        }

        // Get user ID (null for guests in this example)
        $userId = auth()->id();

        // Initiate attempt
        $attempt = $this->attemptService->startAttempt($quiz, $userId);

        return redirect()->route('attempt.question', [
            'quizId' => $quizId,
            'attemptId' => $attempt->id,
            'questionId' => $quiz->questions->first()->id,
        ]);
    }

    /**
     * Show current question for an attempt
     */
    public function showQuestion(Request $request, int $quizId, int $attemptId, int $questionId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt || $attempt->quiz_id !== $quizId) {
            abort(404);
        }

        if ($attempt->isCompleted()) {
            return redirect()->route('attempt.results', [
                'quizId' => $quizId,
                'attemptId' => $attemptId,
            ]);
        }

        $question = $this->attemptService->getQuestion($attempt, $questionId);

        if (!$question) {
            abort(404);
        }

        $questionService = app('App\Services\QuestionService');
        $renderedQuestion = $questionService->renderQuestion($question);

        // Get progress
        $progress = $this->attemptService->getProgress($attempt);

        // Get existing answer if any
        $existingAnswer = $attempt->answers()
            ->where('question_id', $questionId)
            ->first();

        return view('quiz.attempt-question', [
            'quiz' => $attempt->quiz,
            'attempt' => $attempt,
            'question' => $question,
            'renderedQuestion' => $renderedQuestion,
            'existingAnswer' => $existingAnswer,
            'progress' => $progress,
            'prevQuestion' => $this->attemptService->getPreviousQuestion($attempt, $question),
            'nextQuestion' => $this->attemptService->getNextQuestion($attempt, $question),
        ]);
    }

    /**
     * Submit an answer to a question
     */
    public function submitAnswer(Request $request, int $attemptId, int $questionId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt) {
            abort(404);
        }

        if ($attempt->isCompleted()) {
            return response()->json(['error' => 'Attempt already submitted'], 403);
        }

        $question = $this->attemptService->getQuestion($attempt, $questionId);

        if (!$question) {
            abort(404);
        }

        // Get answer based on question type
        $answerData = $this->extractAnswer($request, $question->type);

        try {
            // Submit answer
            $this->attemptService->submitAnswer($attempt, $questionId, $answerData);

            // Auto-save progress
            $this->attemptService->saveProgress($attempt);

            return response()->json([
                'success' => true,
                'message' => 'Answer saved',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Submit the entire quiz for evaluation
     */
    public function submit(int $attemptId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt) {
            abort(404);
        }

        if ($attempt->isCompleted()) {
            return redirect()->route('attempt.results', [
                'quizId' => $attempt->quiz_id,
                'attemptId' => $attempt->id,
            ]);
        }

        // Check if all questions are answered
        if (!$this->attemptService->canSubmit($attempt)) {
            return redirect()
                ->back()
                ->with('error', 'Please answer all questions before submitting');
        }

        // Calculate time taken
        $timeTaken = now()->diffInSeconds($attempt->started_at);
        $attempt->update(['time_taken_seconds' => $timeTaken]);

        // Evaluate attempt
        $evaluationResult = $this->evaluationService->evaluateAttempt($attempt);

        return redirect()->route('attempt.results', [
            'quizId' => $attempt->quiz_id,
            'attemptId' => $attempt->id,
        ])->with('success', 'Quiz submitted successfully');
    }

    /**
     * Show quiz results
     */
    public function showResults(int $quizId, int $attemptId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt || $attempt->quiz_id !== $quizId) {
            abort(404);
        }

        if (!$attempt->isCompleted()) {
            return redirect()->route('attempt.question', [
                'quizId' => $quizId,
                'attemptId' => $attemptId,
                'questionId' => $attempt->quiz->questions->first()->id,
            ]);
        }

        $analysis = $this->evaluationService->getPerformanceAnalysis($attempt);
        $answers = $attempt->answers()->with('question')->get();

        return view('quiz.attempt-results', [
            'quiz' => $attempt->quiz,
            'attempt' => $attempt,
            'analysis' => $analysis,
            'answers' => $answers,
        ]);
    }

    /**
     * Abandon an active attempt
     */
    public function abandon(int $attemptId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt) {
            abort(404);
        }

        $quizId = $attempt->quiz_id;

        if ($this->attemptService->abandonAttempt($attempt)) {
            return redirect()
                ->route('quiz.index')
                ->with('success', 'Attempt abandoned');
        }

        return redirect()
            ->back()
            ->with('error', 'Cannot abandon a completed attempt');
    }

    /**
     * Get attempt progress (AJAX)
     */
    public function getProgress(int $attemptId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt) {
            abort(404);
        }

        $progress = $this->attemptService->getProgress($attempt);

        return response()->json($progress);
    }

    /**
     * Extract answer data based on question type
     */
    private function extractAnswer(Request $request, string $type): array
    {
        return match ($type) {
            'boolean' => [
                'value' => filter_var($request->input('answer'), FILTER_VALIDATE_BOOLEAN),
            ],
            'single_choice' => [
                'value' => (int) $request->input('answer'),
            ],
            'multiple_choice' => [
                'value' => (array) $request->input('answer', []),
            ],
            'number' => [
                'value' => (float) $request->input('answer'),
            ],
            'text' => [
                'value' => (string) $request->input('answer'),
            ],
            default => ['value' => null],
        };
    }
}
