<?php

namespace Tests\Unit\QuestionTypes;

use App\Models\Question;
use App\Models\Option;
use App\QuestionTypes\Types\BooleanType;
use PHPUnit\Framework\TestCase;

/**
 * Unit Test for BooleanType Handler
 *
 * Tests the Strategy pattern implementation for boolean (true/false) questions.
 * Verifies validation, evaluation, and rendering of boolean type questions.
 */
class BooleanTypeTest extends TestCase
{
    private BooleanType $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new BooleanType();
    }

    /**
     * Test: Valid boolean answer validation
     */
    public function test_validate_accepts_valid_boolean_answers(): void
    {
        // Test with true
        $this->assertTrue($this->handler->validate(['value' => true]));
        $this->assertTrue($this->handler->validate(['value' => 1]));
        $this->assertTrue($this->handler->validate(['value' => '1']));
        $this->assertTrue($this->handler->validate(['value' => 'true']));

        // Test with false
        $this->assertTrue($this->handler->validate(['value' => false]));
        $this->assertTrue($this->handler->validate(['value' => 0]));
        $this->assertTrue($this->handler->validate(['value' => '0']));
        $this->assertTrue($this->handler->validate(['value' => 'false']));
    }

    /**
     * Test: Invalid boolean answer validation
     */
    public function test_validate_rejects_invalid_answers(): void
    {
        $this->assertFalse($this->handler->validate(['value' => 'maybe']));
        $this->assertFalse($this->handler->validate(['value' => null]));
        $this->assertFalse($this->handler->validate([])); // Missing 'value' key
        $this->assertFalse($this->handler->validate('not_an_array'));
    }

    /**
     * Test: Evaluate correct boolean answer
     */
    public function test_evaluate_correct_answer(): void
    {
        // Create mock question with correct answer in metadata
        $question = $this->createMockQuestion(true, 1); // correct answer = true, marks = 1

        // User answers: true (correct)
        $result = $this->handler->evaluate($question, ['value' => true]);
        $this->assertEqual($result, 1, 'Should award full marks for correct answer');
    }

    /**
     * Test: Evaluate incorrect boolean answer
     */
    public function test_evaluate_incorrect_answer(): void
    {
        // Create mock question with correct answer = true
        $question = $this->createMockQuestion(true, 1);

        // User answers: false (incorrect)
        $result = $this->handler->evaluate($question, ['value' => false]);
        $this->assertEqual($result, 0, 'Should award 0 marks for incorrect answer');
    }

    /**
     * Test: Evaluate with different mark values
     */
    public function test_evaluate_respects_marks(): void
    {
        // Test with 5 marks
        $question = $this->createMockQuestion(true, 5);

        $result = $this->handler->evaluate($question, ['value' => true]);
        $this->assertEqual($result, 5, 'Should award 5 marks when question has 5 marks');

        // Test with 10 marks
        $question = $this->createMockQuestion(false, 10);

        $result = $this->handler->evaluate($question, ['value' => true]);
        $this->assertEqual($result, 0, 'Should award 0 marks for wrong answer even with 10 marks');
    }

    /**
     * Test: Validate invalid answer format returns 0 marks
     */
    public function test_evaluate_invalid_answer_returns_zero(): void
    {
        $question = $this->createMockQuestion(true, 1);

        $result = $this->handler->evaluate($question, ['value' => 'invalid']);
        $this->assertEqual($result, 0, 'Should return 0 for invalid answer');
    }

    /**
     * Test: Display name
     */
    public function test_get_display_name(): void
    {
        $this->assertEqual($this->handler->getDisplayName(), 'True/False');
    }

    /**
     * Test: Does not support partial scoring
     */
    public function test_does_not_support_partial_scoring(): void
    {
        $this->assertFalse($this->handler->supportsPartialScoring());
    }

    /**
     * Test: Render data structure
     */
    public function test_render_data_returns_correct_structure(): void
    {
        $question = $this->createMockQuestionWithOptions();

        $rendered = $this->handler->renderData($question);

        $this->assertArrayHasKey('type', $rendered);
        $this->assertArrayHasKey('question_text', $rendered);
        $this->assertArrayHasKey('marks', $rendered);
        $this->assertArrayHasKey('options', $rendered);

        $this->assertEqual($rendered['type'], 'boolean');
        $this->assertIsArray($rendered['options']);
    }

    /**
     * Helper: Create mock question
     */
    private function createMockQuestion(bool $correctAnswer, int $marks): Question
    {
        $question = $this->createMock(Question::class);
        $question->type = 'boolean';
        $question->marks = $marks;
        $question->metadata = ['correct_answer' => $correctAnswer];
        $question->question_text = 'Is the sky blue?';

        $question->method('hasOptions')
            ->willReturn(false);

        $question->method('options')
            ->willReturn($this->createMock('Illuminate\Database\Eloquent\Collection'));

        return $question;
    }

    /**
     * Helper: Create mock question with options
     */
    private function createMockQuestionWithOptions(): Question
    {
        $question = $this->createMock(Question::class);
        $question->type = 'boolean';
        $question->marks = 1;
        $question->question_text = 'Is PHP a server-side language?';
        $question->image_url = null;
        $question->video_url = null;

        // Mock options collection
        $optionsCollection = $this->createMock('Illuminate\Database\Eloquent\Collection');
        $optionsCollection->method('map')
            ->willReturnCallback(function ($callback) {
                $option1 = $this->createMock(Option::class);
                $option1->id = 1;
                $option1->option_text = 'True';
                $option1->image_url = null;
                $option1->is_correct = true;

                $option2 = $this->createMock(Option::class);
                $option2->id = 2;
                $option2->option_text = 'False';
                $option2->image_url = null;
                $option2->is_correct = false;

                return collect([$callback($option1), $callback($option2)]);
            });

        $question->method('options')
            ->willReturn($optionsCollection);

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
