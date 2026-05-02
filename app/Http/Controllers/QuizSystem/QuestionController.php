<?php

namespace App\Http\Controllers\QuizSystem;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\QuestionService;
use App\Services\MediaService;
use App\Repositories\QuestionRepository;
use Illuminate\Http\Request;

/**
 * Question Controller
 *
 * Handles question CRUD operations within quizzes.
 * Manages options and media for questions.
 */
class QuestionController extends Controller
{
    public function __construct(
        private QuestionService $questionService,
        private MediaService $mediaService,
        private QuestionRepository $questionRepository,
    ) {}

    /**
     * Store a new question
     */
    public function store(Request $request, int $quizId)
    {
        $quiz = Quiz::findOrFail($quizId);

        $validated = $request->validate([
            'type' => 'required|string',
            'question_text' => 'required|string|max:2000',
            'image_url' => 'nullable|image|max:5120',
            'video_url' => 'nullable|url',
            'marks' => 'integer|min:1|max:100',
            'metadata' => 'nullable|array',
        ]);

        try {
            // Handle image upload
            if ($request->hasFile('image_url')) {
                $validated['image_url'] = $this->mediaService->uploadQuestionImage(
                    $request->file('image_url')
                );
            }

            // Validate video URL
            if (!empty($validated['video_url'])) {
                if (!$this->mediaService->validateVideoUrl($validated['video_url'])) {
                    return back()
                        ->with('error', 'Invalid video URL. Supported: YouTube, Vimeo, Dailymotion');
                }

                $validated['video_url'] = $this->mediaService->getEmbedUrl($validated['video_url']);
            }

            $question = $this->questionService->createQuestion($quizId, $validated);

            return redirect()
                ->back()
                ->with('success', 'Question added successfully');
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Update a question
     */
    public function update(Request $request, int $questionId)
    {
        $question = $this->questionRepository->find($questionId);

        if (!$question) {
            abort(404);
        }

        $validated = $request->validate([
            'question_text' => 'required|string|max:2000',
            'marks' => 'integer|min:1|max:100',
            'video_url' => 'nullable|url',
            'metadata' => 'nullable|array',
        ]);

        try {
            // Handle video URL
            if (!empty($validated['video_url'])) {
                if (!$this->mediaService->validateVideoUrl($validated['video_url'])) {
                    return back()
                        ->with('error', 'Invalid video URL');
                }

                $validated['video_url'] = $this->mediaService->getEmbedUrl($validated['video_url']);
            }

            $this->questionService->updateQuestion($question, $validated);

            return redirect()
                ->back()
                ->with('success', 'Question updated successfully');
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Delete a question
     */
    public function destroy(int $questionId)
    {
        $question = $this->questionRepository->find($questionId);

        if (!$question) {
            abort(404);
        }

        $quizId = $question->quiz_id;
        $this->questionService->deleteQuestion($question);

        return redirect()
            ->route('quiz.edit', $quizId)
            ->with('success', 'Question deleted successfully');
    }

    /**
     * Add option to a question
     */
    public function addOption(Request $request, int $questionId)
    {
        $question = $this->questionRepository->find($questionId);

        if (!$question) {
            abort(404);
        }

        $validated = $request->validate([
            'option_text' => 'nullable|string|max:500',
            'image_url' => 'nullable|image|max:5120',
            'is_correct' => 'boolean',
        ]);

        try {
            // Handle option image upload
            if ($request->hasFile('image_url')) {
                $validated['image_url'] = $this->mediaService->uploadOptionImage(
                    $request->file('image_url')
                );
            }

            $this->questionService->addOption($question, $validated);

            return redirect()
                ->back()
                ->with('success', 'Option added successfully');
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Delete an option
     */
    public function deleteOption(int $optionId)
    {
        $option = \App\Models\Option::findOrFail($optionId);
        $questionId = $option->question_id;
        $quizId = $option->question->quiz_id;

        // Delete image if exists
        if ($option->image_url) {
            $this->mediaService->deleteMedia($option->image_url);
        }

        $option->delete();

        return redirect()
            ->back()
            ->with('success', 'Option deleted successfully');
    }

    /**
     * Reorder questions in a quiz
     */
    public function reorder(Request $request, int $quizId)
    {
        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer',
        ]);

        $this->questionService->reorderQuestions($quizId, $validated['order']);

        return response()->json(['success' => true]);
    }

    /**
     * Get question statistics
     */
    public function statistics(int $questionId)
    {
        $question = $this->questionRepository->find($questionId);

        if (!$question) {
            abort(404);
        }

        $stats = $this->questionService->getQuestionStatistics($question);

        return view('quiz.question-statistics', [
            'question' => $question,
            'stats' => $stats,
        ]);
    }

    /**
     * Validate question before publishing
     */
    public function validate(int $questionId)
    {
        $question = $this->questionRepository->find($questionId);

        if (!$question) {
            abort(404);
        }

        $errors = $this->questionService->validateQuestion($question);

        return response()->json([
            'valid' => empty($errors),
            'errors' => $errors,
        ]);
    }
}
