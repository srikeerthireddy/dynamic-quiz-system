<?php

namespace App\QuestionTypes;

use App\QuestionTypes\Contracts\QuestionTypeInterface;
use App\QuestionTypes\Types\BooleanType;
use App\QuestionTypes\Types\MultipleChoiceType;
use App\QuestionTypes\Types\NumberType;
use App\QuestionTypes\Types\SingleChoiceType;
use App\QuestionTypes\Types\TextType;
use InvalidArgumentException;

/**
 * Question Type Resolver
 *
 * Maps question type strings to their corresponding handler implementations.
 * This resolver enables the Strategy Pattern by returning the appropriate
 * question type handler without using if-else or switch statements.
 *
 * To add a new question type:
 * 1. Create a new class implementing QuestionTypeInterface in app/QuestionTypes/Types/
 * 2. Add mapping in getHandlers() method
 * 3. No other code changes needed!
 */
class QuestionTypeResolver
{
    /**
     * Map of question type strings to handler classes
     */
    private static array $handlers = [
        'boolean' => BooleanType::class,
        'single_choice' => SingleChoiceType::class,
        'multiple_choice' => MultipleChoiceType::class,
        'number' => NumberType::class,
        'text' => TextType::class,
    ];

    /**
     * Resolve and get the handler instance for a question type
     *
     * @param string $type The question type identifier
     * @return QuestionTypeInterface Handler instance
     * @throws InvalidArgumentException If type is not supported
     */
    public static function resolve(string $type): QuestionTypeInterface
    {
        if (!isset(self::$handlers[$type])) {
            throw new InvalidArgumentException(
                "Question type '{$type}' is not supported. Supported types: " .
                implode(', ', array_keys(self::$handlers))
            );
        }

        $handlerClass = self::$handlers[$type];

        return new $handlerClass();
    }

    /**
     * Get all registered question type handlers
     *
     * @return array Associative array of type => handler class
     */
    public static function getHandlers(): array
    {
        return self::$handlers;
    }

    /**
     * Get all available question types with display names
     *
     * @return array List of types with display names
     */
    public static function getAvailableTypes(): array
    {
        $types = [];

        foreach (self::$handlers as $type => $handlerClass) {
            $handler = new $handlerClass();
            $types[$type] = [
                'value' => $type,
                'label' => $handler->getDisplayName(),
                'supports_partial_scoring' => $handler->supportsPartialScoring(),
            ];
        }

        return $types;
    }

    /**
     * Check if a question type is supported
     *
     * @param string $type The question type to check
     * @return bool True if supported, false otherwise
     */
    public static function isSupported(string $type): bool
    {
        return isset(self::$handlers[$type]);
    }

    /**
     * Register a new question type handler (for runtime extension)
     *
     * @param string $type The question type identifier
     * @param string $handlerClass FQCN of handler class
     * @throws InvalidArgumentException If handler doesn't implement interface
     */
    public static function register(string $type, string $handlerClass): void
    {
        if (!in_array(QuestionTypeInterface::class, class_implements($handlerClass))) {
            throw new InvalidArgumentException(
                "Handler class '{$handlerClass}' must implement QuestionTypeInterface"
            );
        }

        self::$handlers[$type] = $handlerClass;
    }
}
