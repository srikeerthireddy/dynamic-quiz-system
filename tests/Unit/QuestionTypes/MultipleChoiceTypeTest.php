<?php

namespace Tests\Unit\QuestionTypes;

use App\Models\Question;
use App\Models\Option;
use App\QuestionTypes\Types\MultipleChoiceType;
use PHPUnit\Framework\TestCase;

/**
 * Unit Test for MultipleChoiceType Handler
 *
 * Tests the Strategy pattern implementation for multiple choice questions.
 * Verifies all-or-nothing scoring logic and validation.
 */
class MultipleChoiceTypeTest extends TestCase
{
    private MultipleChoiceType $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new MultipleChoiceType();
    }

    /**
     * Test: Valid multiple choice answer validation
     */
    public function test_validate_accepts_valid_array_of_ids(): void
    {
        // Single option selected
        $this->assertTrue($this->handler->validate(['value' => [1]]));

        // Multiple options selected
        $this->assertTrue($this->handler->validate(['value' => [1, 2]]));
        $this->assertTrue($this->handler->validate(['value' => [1, 2, 3]]));

        // String IDs should also work (numeric strings)
        $this->assertTrue($this->handler->validate(['value' => ['1', '2']]));
    }

    /**
     * Test: Invalid multiple choice answer validation
     */
    public function test_validate_rejects_invalid_answers(): void
    {
        // Empty array
        $this->assertFalse($this->handler->validate(['value' => []]));

        // Non-numeric IDs
        $this->assertFalse($this->handler->validate(['value' => ['a', 'b']]));

        // Missing 'value' key
        $this->assertFalse($this->handler->validate([]));

        // Not an array
        $this->assertFalse($this->handler->validate(['value' => 'not_array']));

        // null
        $this->assertFalse($this->handler->validate(['value' => null]));
    }

    /**
     * Test: Evaluate all correct options selected (full marks)
     */
    public function test_evaluate_all_correct_options_selected(): void
    {
        // Question: Which of these are fruits? (correct: 1, 2)
        $question = $this->createMockMultipleChoiceQuestion([1, 2], 2);

        // User selects both correct options
        $result = $this->handler->evaluate($question, ['value' => [1, 2]]);

        $this->assertEqual($result, 2, 'Should award full marks when all correct options selected');
    }

    /**
     * Test: Evaluate partial selection (missing some correct options)
     */
    public function test_evaluate_partial_selection_no_marks(): void
    {
        // Question: Which are fruits? (correct: 1, 2) - all-or-nothing scoring
        $question = $this->createMockMultipleChoiceQuestion([1, 2], 2);

        // User selects only one correct option (missing option 2)
        $result = $this->handler->evaluate($question, ['value' => [1]]);

        $this->assertEqual($result, 0, 'All-or-nothing: Should award 0 marks for incomplete selection');
    }

    /**
     * Test: Evaluate incorrect options selected
     */
    public function test_evaluate_incorrect_options_selected(): void
    {
        // Question: Which are fruits? (correct: 1, 2)
        $question = $this->createMockMultipleChoiceQuestion([1, 2], 2);

        // User selects wrong options (3, 4)
        $result = $this->handler->evaluate($question, ['value' => [3, 4]]);

        $this->assertEqual($result, 0, 'Should award 0 marks for incorrect selection');
    }

    /**
     * Test: Evaluate mix of correct and incorrect options
     */
    public function test_evaluate_mix_of_correct_and_incorrect(): void
    {
        // Question: Which are fruits? (correct: 1, 2)
        $question = $this->createMockMultipleChoiceQuestion([1, 2], 2);

        // User selects correct option 1 but also incorrect option 3
        $result = $this->handler->evaluate($question, ['value' => [1, 3]]);

        $this->assertEqual($result, 0, 'All-or-nothing: Should award 0 marks for extra incorrect selection');
    }

    /**
     * Test: Evaluate with different mark values
     */
    public function test_evaluate_respects_marks(): void
    {
        // Question with 5 marks
        $question = $this->createMockMultipleChoiceQuestion([1, 2], 5);

        $result = $this->handler->evaluate($question, ['value' => [1, 2]]);

        $this->assertEqual($result, 5, 'Should award 5 marks when correct and question has 5 marks');
    }

    /**
     * Test: Evaluate invalid answer format
     */
    public function test_evaluate_invalid_answer_format(): void
    {
        $question = $this->createMockMultipleChoiceQuestion([1, 2], 2);

        $result = $this->handler->evaluate($question, ['value' => 'invalid']);

        $this->assertEqual($result, 0, 'Should return 0 for invalid answer format');
    }

    /**
     * Test: Display name
     */
    public function test_get_display_name(): void
    {
        $this->assertEqual($this->handler->getDisplayName(), 'Multiple Choice');
    }

    /**
     * Test: Supports partial scoring capability
     */
    public function test_supports_partial_scoring(): void
    {
        $this->assertTrue($this->handler->supportsPartialScoring());
    }

    /**
     * Test: Render data structure
     */
    public function test_render_data_returns_correct_structure(): void
    {
        $question = $this->createMockMultipleChoiceQuestion([1, 2], 2);

        $rendered = $this->handler->renderData($question);

        $this->assertArrayHasKey('type', $rendered);
        $this->assertArrayHasKey('question_text', $rendered);
        $this->assertArrayHasKey('marks', $rendered);
        $this->assertArrayHasKey('options', $rendered);

        $this->assertEqual($rendered['type'], 'multiple_choice');
        $this->assertIsArray($rendered['options']);
    }

    /**
     * Test: Single correct option in multiple choice
     */
    public function test_evaluate_single_correct_option_scenario(): void
    {
        // Question with only 1 correct option (but still multiple_choice type)
        $question = $this->createMockMultipleChoiceQuestion([1], 3);

        // User selects the correct option
        $result = $this->handler->evaluate($question, ['value' => [1]]);

        $this->assertEqual($result, 3, 'Should award marks when single correct option selected');
    }

    /**
     * Test: Option IDs in different order
     */
    public function test_evaluate_correct_options_different_order(): void
    {
        // Question: correct options are 2, 4, 1
        $question = $this->createMockMultipleChoiceQuestion([2, 4, 1], 3);

        // User selects: 1, 2, 4 (different order but same options)
        $result = $this->handler->evaluate($question, ['value' => [1, 2, 4]]);

        $this->assertEqual($result, 3, 'Should award marks regardless of option selection order');
    }

    /**
     * Helper: Create mock multiple choice question
     */
    private function createMockMultipleChoiceQuestion(array $correctOptionIds, int $marks): Question
    {
        $question = $this->createMock(Question::class);
        $question->type = 'multiple_choice';
        $question->marks = $marks;
        $question->question_text = 'Which of these are fruits?';
        $question->image_url = null;
        $question->video_url = null;
        $question->metadata = ['hint' => 'Select all that apply'];

        // Mock options method to return correct options
        $question->method('options')
            ->willReturnCallback(function () use ($correctOptionIds) {
                $queryBuilder = $this->createMock('Illuminate\Database\Eloquent\Builder');

                $queryBuilder->method('where')
                    ->with('is_correct', true)
                    ->willReturnSelf();

                $queryBuilder->method('pluck')
                    ->with('id')
                    ->willReturn(collect($correctOptionIds));

                return $queryBuilder;
            });

        return $question;
    }

    /**
     * Assert equal wrapper for compatibility
     */
    private function assertEqual($actual, $expected, string $message = ''): void
    {
        $this->assertEquals($expected, $actual, $message);
    }
}
