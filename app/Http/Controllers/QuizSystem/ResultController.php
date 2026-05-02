<?php

namespace App\Http\Controllers\QuizSystem;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Attempt;
use App\Services\EvaluationService;
use App\Repositories\AttemptRepository;
use Illuminate\Http\Request;

/**
 * Result Controller
 *
 * Handles result display and analytics.
 * Shows detailed breakdowns and performance analysis.
 */
class ResultController extends Controller
{
    public function __construct(
        private EvaluationService $evaluationService,
        private AttemptRepository $attemptRepository,
    ) {}

    /**
     * Show comprehensive results page
     */
    public function show(int $quizId, int $attemptId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt || $attempt->quiz_id !== $quizId) {
            abort(404);
        }

        if (!$attempt->isCompleted()) {
            abort(403, 'Attempt not yet submitted');
        }

        $analysis = $this->evaluationService->getPerformanceAnalysis($attempt);
        $answers = $attempt->answers()->with('question.options')->get();

        return view('quiz.results', [
            'quiz' => $attempt->quiz,
            'attempt' => $attempt,
            'analysis' => $analysis,
            'answers' => $answers,
        ]);
    }

    /**
     * Show answer details for a specific question
     */
    public function answerDetail(int $attemptId, int $questionId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt || !$attempt->isCompleted()) {
            abort(403);
        }

        $answer = $attempt->answers()
            ->where('question_id', $questionId)
            ->with('question.options')
            ->firstOrFail();

        return response()->json([
            'question_id' => $answer->question_id,
            'question_text' => $answer->question->question_text,
            'question_type' => $answer->question->type,
            'user_answer' => $answer->formatted_answer,
            'is_correct' => $answer->is_correct,
            'marks_obtained' => $answer->marks_obtained,
            'max_marks' => $answer->max_marks,
            'explanation' => $answer->explanation,
            'accuracy_percentage' => $answer->accuracy_percentage,
        ]);
    }

    /**
     * Export results as PDF
     */
    public function exportPdf(int $quizId, int $attemptId)
    {
        $attempt = $this->attemptRepository->find($attemptId);

        if (!$attempt || $attempt->quiz_id !== $quizId) {
            abort(404);
        }

        if (!$attempt->isCompleted()) {
            abort(403);
        }

        $analysis = $this->evaluationService->getPerformanceAnalysis($attempt);
        $answers = $attempt->answers()->with('question.options')->get();

        // This would typically use a library like mPDF or DOMPDF
        // For now, returning JSON; implement actual PDF generation
        return response()->json([
            'message' => 'PDF generation would be implemented here',
            'quiz_title' => $attempt->quiz->title,
            'total_score' => $attempt->total_score,
            'percentage' => $attempt->percentage,
        ]);
    }

    /**
     * Show quiz statistics/analytics (admin view)
     */
    public function quizAnalytics(int $quizId)
    {
        $quiz = Quiz::with('attempts', 'questions')->findOrFail($quizId);

        $completedAttempts = $quiz->attempts()
            ->whereNotNull('submitted_at')
            ->get();

        $analytics = [
            'total_attempts' => $quiz->attempts()->count(),
            'completed_attempts' => $completedAttempts->count(),
            'in_progress_attempts' => $quiz->attempts()->whereNull('submitted_at')->count(),
            'average_score' => $completedAttempts->avg('total_score') ?? 0,
            'average_percentage' => $completedAttempts->avg('percentage') ?? 0,
            'pass_rate' => $completedAttempts->count() > 0
                ? ($completedAttempts->where('is_passed', true)->count() / $completedAttempts->count() * 100)
                : 0,
            'min_score' => $completedAttempts->min('total_score'),
            'max_score' => $completedAttempts->max('total_score'),
        ];

        // Question-wise analytics
        $questionAnalytics = [];
        foreach ($quiz->questions as $question) {
            $questionAnalytics[] = [
                'question_id' => $question->id,
                'question_text' => $question->question_text,
                'type' => $question->type,
                'marks' => $question->marks,
                'correct_rate' => $this->getQuestionCorrectRate($question->id),
                'average_marks' => $this->getQuestionAverageMarks($question->id),
            ];
        }

        return view('quiz.analytics', [
            'quiz' => $quiz,
            'analytics' => $analytics,
            'questionAnalytics' => $questionAnalytics,
            'recentAttempts' => $completedAttempts
                ->sortByDesc('submitted_at')
                ->take(10),
        ]);
    }

    /**
     * Show leaderboard for a quiz
     */
    public function leaderboard(int $quizId, Request $request)
    {
        $quiz = Quiz::findOrFail($quizId);

        $limit = (int) $request->get('limit', 50);

        $leaderboard = $quiz->attempts()
            ->whereNotNull('submitted_at')
            ->with('user')
            ->orderByDesc('percentage')
            ->orderByDesc('total_score')
            ->limit($limit)
            ->get()
            ->map(function ($attempt, $index) {
                return [
                    'rank' => $index + 1,
                    'user' => $attempt->user?->name ?? $attempt->user_email ?? 'Guest',
                    'score' => $attempt->total_score,
                    'percentage' => $attempt->percentage,
                    'passed' => $attempt->is_passed,
                    'time_taken' => $attempt->time_readable,
                ];
            });

        return view('quiz.leaderboard', [
            'quiz' => $quiz,
            'leaderboard' => $leaderboard,
        ]);
    }

    /**
     * Get question correct rate
     */
    private function getQuestionCorrectRate(int $questionId): float
    {
        $answers = \App\Models\Answer::where('question_id', $questionId)->get();

        if ($answers->isEmpty()) {
            return 0;
        }

        $correctCount = $answers->where('is_correct', true)->count();

        return ($correctCount / $answers->count()) * 100;
    }

    /**
     * Get question average marks
     */
    private function getQuestionAverageMarks(int $questionId): float
    {
        return \App\Models\Answer::where('question_id', $questionId)->avg('marks_obtained') ?? 0;
    }
}
