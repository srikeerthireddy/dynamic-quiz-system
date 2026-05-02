<?php

namespace App\Http\Controllers\QuizSystem;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Services\QuizService;
use App\Repositories\QuizRepository;
use Illuminate\Http\Request;

/**
 * Quiz Controller
 *
 * Handles quiz management endpoints: CRUD operations, publishing, statistics.
 * All business logic delegated to QuizService.
 */
class QuizController extends Controller
{
    public function __construct(
        private QuizService $quizService,
        private QuizRepository $quizRepository,
    ) {}

    /**
     * List all quizzes
     */
    public function index(Request $request)
    {
        $filter = $request->get('filter', 'all'); // all, published, draft
        $perPage = (int) $request->get('per_page', 15);

        $quizzes = match ($filter) {
            'published' => $this->quizRepository->getPublished($perPage),
            'draft' => $this->quizRepository->all($perPage),
            default => $this->quizRepository->all($perPage),
        };

        return view('quiz.index', [
            'quizzes' => $quizzes,
            'filter' => $filter,
        ]);
    }

    /**
     * Show quiz creation form
     */
    public function create()
    {
        return view('quiz.edit');
    }

    /**
     * Store a new quiz
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'passing_percentage' => 'integer|min:0|max:100',
            'show_results_immediately' => 'boolean',
        ]);

        $quiz = $this->quizService->createQuiz($validated);

        return redirect()
            ->route('quiz.edit', $quiz->id)
            ->with('success', 'Quiz created successfully');
    }

    /**
     * Show quiz details and question management
     */
    public function edit(int $id)
    {
        $quiz = $this->quizRepository->getWithRelations($id);

        if (!$quiz) {
            abort(404);
        }

        return view('quiz.edit', [
            'quiz' => $quiz,
            'questions' => $quiz->questions,
            'stats' => $this->quizService->getQuizStatistics($id),
        ]);
    }

    /**
     * Update quiz metadata
     */
    public function update(Request $request, int $id)
    {
        $quiz = $this->quizRepository->find($id);

        if (!$quiz) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'passing_percentage' => 'integer|min:0|max:100',
            'show_results_immediately' => 'boolean',
        ]);

        $this->quizService->updateQuiz($id, $validated);

        return redirect()
            ->back()
            ->with('success', 'Quiz updated successfully');
    }

    /**
     * Publish a quiz
     */
    public function publish(int $id)
    {
        try {
            $this->quizService->publishQuiz($id);

            return redirect()
                ->back()
                ->with('success', 'Quiz published successfully');
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Unpublish a quiz
     */
    public function unpublish(int $id)
    {
        $this->quizService->unpublishQuiz($id);

        return redirect()
            ->back()
            ->with('success', 'Quiz unpublished successfully');
    }

    /**
     * Delete a quiz
     */
    public function destroy(int $id)
    {
        $this->quizService->deleteQuiz($id);

        return redirect()
            ->route('quiz.index')
            ->with('success', 'Quiz deleted successfully');
    }

    /**
     * Duplicate a quiz
     */
    public function duplicate(int $id)
    {
        try {
            $newQuiz = $this->quizService->duplicateQuiz($id);

            return redirect()
                ->route('quiz.edit', $newQuiz->id)
                ->with('success', 'Quiz duplicated successfully');
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Show quiz statistics and attempts
     */
    public function statistics(int $id)
    {
        $quiz = $this->quizRepository->find($id);

        if (!$quiz) {
            abort(404);
        }

        $stats = $this->quizService->getQuizStatistics($id);
        $attempts = $quiz->attempts()
            ->whereNotNull('submitted_at')
            ->with('user')
            ->orderBy('submitted_at', 'desc')
            ->paginate(20);

        return view('quiz.statistics', [
            'quiz' => $quiz,
            'stats' => $stats,
            'attempts' => $attempts,
        ]);
    }

    /**
     * Get available question types
     */
    public function getQuestionTypes()
    {
        $questionService = app('App\Services\QuestionService');

        return response()->json([
            'types' => $questionService->getAvailableQuestionTypes(),
        ]);
    }
}
