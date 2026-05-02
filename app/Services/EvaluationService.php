<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Question;
use App\QuestionTypes\QuestionTypeResolver;

/**
 * Evaluation Service
 *
 * Handles answer evaluation and scoring.
 * Uses Strategy Pattern via QuestionTypeResolver - completely handler-agnostic.
 * Each answer is evaluated by its corresponding handler, no conditionals.
 */
class EvaluationService
{
    /**
     * Evaluate a single answer
     *
     * @param Question $question The question being answered
     * @param mixed $answer The user's answer
     * @return array Result containing marks and correctness
     */
    public function evaluateAnswer(Question $question, mixed $answer): array
    {
        // Get the handler for this question type
        $handler = QuestionTypeResolver::resolve($question->type);

        // Validate answer format
        if (!$handler->validate($answer)) {
            return [
                'is_correct' => false,
                'marks_obtained' => 0,
                'max_marks' => $question->marks,
                'explanation' => 'Invalid answer format',
            ];
        }

        // Evaluate using handler
        $marksObtained = $handler->evaluate($question, $answer);
        $isCorrect = $marksObtained > 0;

        return [
            'is_correct' => $isCorrect,
            'marks_obtained' => $marksObtained,
            'max_marks' => $question->marks,
            'formatted_answer' => $this->formatAnswer($question, $answer),
            'explanation' => $question->metadata['explanation'] ?? null,
        ];
    }

    /**
     * Evaluate all answers in an attempt and update scores
     *
     * @param Attempt $attempt The attempt to evaluate
     * @return array Summary of evaluation results
     */
    public function evaluateAttempt(Attempt $attempt): array
    {
        $totalScore = 0;
        $totalMarks = 0;
        $evaluationDetails = [];

        // Get all answers for this attempt
        $answers = $attempt->answers()->with('question')->get();

        foreach ($answers as $answer) {
            $question = $answer->question;
            $totalMarks += $question->marks;

            // Get handler and evaluate
            $handler = QuestionTypeResolver::resolve($question->type);

            if ($handler->validate($answer->answer_value)) {
                $marksObtained = $handler->evaluate($question, $answer->answer_value);
                $totalScore += $marksObtained;

                $answer->update([
                    'marks_obtained' => $marksObtained,
                    'is_correct' => $marksObtained > 0,
                ]);
            } else {
                $answer->update([
                    'marks_obtained' => 0,
                    'is_correct' => false,
                ]);
            }

            $evaluationDetails[] = [
                'question_id' => $question->id,
                'marks_obtained' => $answer->marks_obtained,
                'max_marks' => $question->marks,
                'is_correct' => $answer->is_correct,
            ];
        }

        // Calculate percentage and pass status
        $percentage = $totalMarks > 0 ? ($totalScore / $totalMarks) * 100 : 0;
        $isPassed = $percentage >= $attempt->quiz->passing_percentage;

        // Update attempt with results
        $attempt->update([
            'total_score' => $totalScore,
            'total_marks' => $totalMarks,
            'percentage' => round($percentage, 2),
            'is_passed' => $isPassed,
            'submitted_at' => now(),
        ]);

        return [
            'total_score' => $totalScore,
            'total_marks' => $totalMarks,
            'percentage' => round($percentage, 2),
            'is_passed' => $isPassed,
            'details' => $evaluationDetails,
        ];
    }

    /**
     * Format answer for display (handler-specific)
     */
    private function formatAnswer(Question $question, mixed $answer): string
    {
        $handler = QuestionTypeResolver::resolve($question->type);

        return match ($question->type) {
            'boolean' => $answer['value'] ? 'True' : 'False',
            'single_choice' => $this->formatOptionAnswer($answer['value']),
            'multiple_choice' => $this->formatMultipleOptionAnswers((array) $answer['value']),
            'number' => (string) $answer['value'],
            'text' => substr($answer['value'], 0, 100),
            default => 'N/A',
        };
    }

    /**
     * Get option text by ID
     */
    private function formatOptionAnswer(int $optionId): string
    {
        $option = \App\Models\Option::find($optionId);
        return $option ? $option->option_text : 'N/A';
    }

    /**
     * Get multiple option texts by IDs
     */
    private function formatMultipleOptionAnswers(array $optionIds): string
    {
        $options = \App\Models\Option::whereIn('id', $optionIds)
            ->pluck('option_text')
            ->toArray();

        return implode(', ', $options);
    }

    /**
     * Get performance analysis for an attempt
     */
    public function getPerformanceAnalysis(Attempt $attempt): array
    {
        $answers = $attempt->answers()->with('question')->get();

        $analysis = [
            'total_questions' => $answers->count(),
            'correct_answers' => $answers->where('is_correct', true)->count(),
            'incorrect_answers' => $answers->where('is_correct', false)->count(),
            'total_score' => $attempt->total_score,
            'total_marks' => $attempt->total_marks,
            'percentage' => $attempt->percentage,
            'is_passed' => $attempt->is_passed,
            'time_taken' => $attempt->time_taken_seconds,
            'by_question_type' => $this->analyzeByQuestionType($answers),
        ];

        return $analysis;
    }

    /**
     * Analyze performance by question type
     */
    private function analyzeByQuestionType($answers): array
    {
        $byType = [];

        foreach ($answers as $answer) {
            $type = $answer->question->type;

            if (!isset($byType[$type])) {
                $byType[$type] = [
                    'type' => $type,
                    'total' => 0,
                    'correct' => 0,
                    'marks_obtained' => 0,
                    'max_marks' => 0,
                ];
            }

            $byType[$type]['total']++;
            if ($answer->is_correct) {
                $byType[$type]['correct']++;
            }
            $byType[$type]['marks_obtained'] += $answer->marks_obtained;
            $byType[$type]['max_marks'] += $answer->question->marks;
        }

        return array_values($byType);
    }
}
