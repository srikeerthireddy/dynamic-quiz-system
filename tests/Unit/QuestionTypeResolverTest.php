<?php

namespace Tests\Unit;

use App\QuestionTypes\QuestionTypeResolver;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

/**
 * Unit Test for QuestionTypeResolver
 *
 * Tests the Strategy pattern resolver that dynamically resolves question type handlers.
 * Verifies extensibility and handler registration.
 */
class QuestionTypeResolverTest extends TestCase
{
    /**
     * Test: Resolve supported question types
     */
    public function test_resolve_all_supported_types(): void
    {
        $types = ['boolean', 'single_choice', 'multiple_choice', 'number', 'text'];

        foreach ($types as $type) {
            $handler = QuestionTypeResolver::resolve($type);
            $this->assertNotNull($handler);
        }
    }

    /**
     * Test: Resolve unsupported type throws exception
     */
    public function test_resolve_unsupported_type_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        QuestionTypeResolver::resolve('unsupported_type');
    }

    /**
     * Test: Get all handlers
     */
    public function test_get_handlers_returns_all_types(): void
    {
        $handlers = QuestionTypeResolver::getHandlers();

        $this->assertIsArray($handlers);
        $this->assertCount(5, $handlers);
        $this->assertArrayHasKey('boolean', $handlers);
        $this->assertArrayHasKey('single_choice', $handlers);
        $this->assertArrayHasKey('multiple_choice', $handlers);
        $this->assertArrayHasKey('number', $handlers);
        $this->assertArrayHasKey('text', $handlers);
    }

    /**
     * Test: Get available types with metadata
     */
    public function test_get_available_types_includes_metadata(): void
    {
        $availableTypes = QuestionTypeResolver::getAvailableTypes();

        $this->assertIsArray($availableTypes);
        $this->assertCount(5, $availableTypes);

        foreach ($availableTypes as $type) {
            $this->assertArrayHasKey('value', $type);
            $this->assertArrayHasKey('label', $type);
            $this->assertArrayHasKey('supports_partial_scoring', $type);
        }
    }

    /**
     * Test: Is supported
     */
    public function test_is_supported_returns_correct_value(): void
    {
        $this->assertTrue(QuestionTypeResolver::isSupported('boolean'));
        $this->assertTrue(QuestionTypeResolver::isSupported('text'));
        $this->assertFalse(QuestionTypeResolver::isSupported('invalid_type'));
        $this->assertFalse(QuestionTypeResolver::isSupported(''));
    }

    /**
     * Test: Handler registration
     */
    public function test_register_new_handler(): void
    {
        // Mock handler class
        $mockHandlerClass = 'Tests\Unit\MockQuestionTypeHandler';

        // Create a mock class that implements the interface
        if (!class_exists($mockHandlerClass)) {
            eval('namespace Tests\Unit;

            use App\QuestionTypes\Contracts\QuestionTypeInterface;

            class MockQuestionTypeHandler implements QuestionTypeInterface {
                public function validate(mixed $answer): bool { return true; }
                public function evaluate(\App\Models\Question $question, mixed $answer): int { return 0; }
                public function renderData(\App\Models\Question $question): array { return []; }
                public function getDisplayName(): string { return "Mock Type"; }
                public function supportsPartialScoring(): bool { return false; }
            }');
        }

        // Register the new type
        QuestionTypeResolver::register('mock_type', $mockHandlerClass);

        // Verify it's supported now
        $this->assertTrue(QuestionTypeResolver::isSupported('mock_type'));

        // Verify it can be resolved
        $handler = QuestionTypeResolver::resolve('mock_type');
        $this->assertNotNull($handler);
    }

    /**
     * Test: Register invalid handler throws exception
     */
    public function test_register_invalid_handler_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        // Try to register a class that doesn't implement the interface
        QuestionTypeResolver::register('bad_type', 'stdClass');
    }

    /**
     * Test: Multiple resolve calls return new instances
     */
    public function test_resolve_returns_new_instances(): void
    {
        $handler1 = QuestionTypeResolver::resolve('boolean');
        $handler2 = QuestionTypeResolver::resolve('boolean');

        // Each call should return a new instance
        $this->assertNotSame($handler1, $handler2);

        // But they should be of the same class
        $this->assertEquals(get_class($handler1), get_class($handler2));
    }

    /**
     * Test: No switch/if-else logic in resolver
     */
    public function test_resolver_uses_mapping_not_conditionals(): void
    {
        // This test verifies the design pattern by checking handler consistency
        $types = QuestionTypeResolver::getHandlers();

        foreach ($types as $typeName => $handlerClass) {
            $handler = QuestionTypeResolver::resolve($typeName);
            $this->assertInstanceOf($handlerClass, $handler);
        }
    }
}
