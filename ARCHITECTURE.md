# Architecture Documentation

## System Overview

The Dynamic Quiz System is built on **three core design patterns** that enable extensibility, testability, and maintainability without runtime conditionals.

### Design Patterns Used

1. **Strategy Pattern** — Question type handlers
2. **Repository Pattern** — Data access abstraction
3. **Service Layer Pattern** — Business logic isolation

---

## 1. Strategy Pattern: Question Type System

### Problem Statement
Traditional quiz systems use switch/case or if-else chains for different question types:

```php
// ❌ BAD: Violates Open/Closed Principle
switch($question->type) {
    case 'boolean':
        // Validate boolean...
        break;
    case 'single_choice':
        // Validate single choice...
        break;
    // Adding new type requires modification here
}
```

**Issues**:
- Modifying existing code to add new types (violates Open/Closed Principle)
- Mixed concerns in one massive method
- Hard to test individual type logic
- Duplicate code across question handling

### Solution: Strategy Pattern Implementation

**Architecture**:
```
QuestionTypeInterface (Contract)
    ↑
    ├── BooleanType
    ├── SingleChoiceType
    ├── MultipleChoiceType
    ├── NumberType
    └── TextType

QuestionTypeResolver (Static Mapper)
    └── resolve(type) → Handler Instance
```

**Key Components**:

#### 1. Contract (Interface)
```php
// app/QuestionTypes/Contracts/QuestionTypeInterface.php
interface QuestionTypeInterface {
    public function validate(mixed $answer): bool;
    public function evaluate(Question $question, mixed $answer): int;
    public function renderData(Question $question): array;
    public function getDisplayName(): string;
    public function supportsPartialScoring(): bool;
}
```

Each method has **single responsibility**:
- `validate()` — Format validation only
- `evaluate()` — Scoring logic only
- `renderData()` — UI data preparation
- `getDisplayName()` — Metadata
- `supportsPartialScoring()` — Capability declaration

#### 2. Handlers (Strategy Implementations)

**Example: BooleanType**
```php
class BooleanType implements QuestionTypeInterface {
    public function validate(mixed $answer): bool {
        // Accept true/false/0/1/'true'/'false'
        return is_bool($answer) || in_array($answer, [0, 1, '0', '1', 'true', 'false']);
    }

    public function evaluate(Question $question, mixed $answer): int {
        // Compare against metadata['correct_answer']
        $correct = $question->metadata['correct_answer'] ?? false;
        return $this->normalize($answer) === $correct ? $question->marks : 0;
    }

    public function renderData(Question $question): array {
        return [
            'type' => 'boolean',
            'question_text' => $question->question_text,
            'marks' => $question->marks,
            'options' => $question->options->map([...])->toArray(),
        ];
    }

    public function getDisplayName(): string {
        return 'True/False';
    }

    public function supportsPartialScoring(): bool {
        return false; // All-or-nothing
    }
}
```

**Example: MultipleChoiceType**
```php
class MultipleChoiceType implements QuestionTypeInterface {
    public function validate(mixed $answer): bool {
        // Accept [1, 2, 3] format
        return is_array($answer) && count($answer) > 0 && 
               all(is_numeric(...), $answer);
    }

    public function evaluate(Question $question, mixed $answer): int {
        // ALL-OR-NOTHING: All correct must be selected, no extra incorrect
        $correctIds = $question->options()
            ->where('is_correct', true)
            ->pluck('id')
            ->toArray();

        $selectedIds = array_map('intval', (array)$answer['value']);
        
        // Strict comparison: same IDs, same order doesn't matter
        if (count($selectedIds) !== count($correctIds)) {
            return 0;
        }

        return empty(array_diff($correctIds, $selectedIds)) ? $question->marks : 0;
    }

    public function supportsPartialScoring(): bool {
        return true; // Could enable keyword matching
    }
}
```

**Example: TextType with Partial Scoring**
```php
class TextType implements QuestionTypeInterface {
    public function evaluate(Question $question, mixed $answer): int {
        $userAnswer = strtolower($answer['value']);
        $correctAnswer = strtolower($question->metadata['correct_answer']);

        // Exact match
        if ($userAnswer === $correctAnswer) {
            return $question->marks;
        }

        // Acceptable alternatives
        $alternatives = $question->metadata['acceptable_answers'] ?? [];
        if (in_array($userAnswer, array_map('strtolower', $alternatives))) {
            return $question->marks;
        }

        // Partial scoring via keyword matching
        if ($this->supportsPartialScoring()) {
            $keywords = $question->metadata['keywords'] ?? [];
            $matchedCount = count(array_filter($keywords, 
                fn($k) => str_contains($userAnswer, strtolower($k))
            ));
            return (int)($question->marks * ($matchedCount / count($keywords)));
        }

        return 0;
    }

    public function supportsPartialScoring(): bool {
        return true;
    }
}
```

#### 3. Resolver (No Conditionals!)

```php
// app/QuestionTypes/QuestionTypeResolver.php
class QuestionTypeResolver {
    private static array $handlers = [
        'boolean' => BooleanType::class,
        'single_choice' => SingleChoiceType::class,
        'multiple_choice' => MultipleChoiceType::class,
        'number' => NumberType::class,
        'text' => TextType::class,
    ];

    /**
     * Resolve question type to handler instance
     * Zero if-else logic — pure mapping + instantiation
     */
    public static function resolve(string $type): QuestionTypeInterface {
        if (!isset(self::$handlers[$type])) {
            throw new InvalidArgumentException("Type '$type' not supported");
        }

        $handlerClass = self::$handlers[$type];
        return new $handlerClass();
    }

    /**
     * Register new handler at runtime (extensibility)
     */
    public static function register(string $type, string $handlerClass): void {
        if (!in_array(QuestionTypeInterface::class, 
            class_implements($handlerClass))) {
            throw new InvalidArgumentException("Handler must implement interface");
        }

        self::$handlers[$type] = $handlerClass;
    }

    public static function isSupported(string $type): bool {
        return isset(self::$handlers[$type]);
    }

    public static function getAvailableTypes(): array {
        return array_map(function($type, $class) {
            $instance = new $class();
            return [
                'value' => $type,
                'label' => $instance->getDisplayName(),
                'supports_partial_scoring' => $instance->supportsPartialScoring(),
            ];
        }, array_keys(self::$handlers), self::$handlers);
    }
}
```

**Key: No switch/case/if-else anywhere!**

### Benefits

✅ **Open/Closed Principle**: Open for extension (register new types), closed for modification  
✅ **Single Responsibility**: Each handler has one job  
✅ **Dependency Inversion**: Code depends on interface, not implementations  
✅ **Easy Testing**: Test each handler in isolation  
✅ **Runtime Extensibility**: `QuestionTypeResolver::register()` allows plugin system  

### Adding New Question Type (Zero Changes to Existing Code)

```php
// 1. Create handler
class ImageSelectType implements QuestionTypeInterface {
    public function validate(mixed $answer): bool { ... }
    public function evaluate(Question $question, mixed $answer): int { ... }
    public function renderData(Question $question): array { ... }
    public function getDisplayName(): string { return 'Image Selection'; }
    public function supportsPartialScoring(): bool { return false; }
}

// 2. Register (one line in QuestionTypeResolver)
'image_select' => ImageSelectType::class,

// 3. Done! EvaluationService automatically uses it
```

---

## 2. Repository Pattern: Data Abstraction

### Purpose
Isolate data access logic from business logic. Services never directly query models.

### Architecture

```
Models (Eloquent)
    ↓
Repositories (Query Builders)
    ↓
Services (Business Logic)
    ↓
Controllers (HTTP)
```

### Repository Classes

**QuizRepository.php** (10 methods)
```php
class QuizRepository {
    public function all($perPage = 15): LengthAwarePaginator { ... }
    public function getPublished($perPage = 15): LengthAwarePaginator { ... }
    public function find(int $id): ?Quiz { ... }
    public function create(array $data): Quiz { ... }
    public function update(Quiz $quiz, array $data): Quiz { ... }
    public function delete(Quiz $quiz): bool { ... }
    public function getStatistics(int $quizId): array {
        return [
            'total_attempts' => ...,
            'completed_attempts' => ...,
            'average_score' => ...,
            'pass_rate' => ...,
        ];
    }
}
```

**QuestionRepository.php** (8 methods)
```php
class QuestionRepository {
    public function getByQuiz(int $quizId): Collection {
        return Question::where('quiz_id', $quizId)
            ->with('options')
            ->orderBy('order')
            ->get();
    }

    public function getNext(int $quizId, int $currentOrder): ?Question {
        return Question::where('quiz_id', $quizId)
            ->where('order', '>', $currentOrder)
            ->orderBy('order')
            ->first();
    }

    public function getTotalMarks(int $quizId): int {
        return Question::where('quiz_id', $quizId)->sum('marks');
    }
}
```

**AttemptRepository.php** (7 methods)
```php
class AttemptRepository {
    public function getActiveAttempt(int $userId, int $quizId): ?Attempt {
        return Attempt::where('user_id', $userId)
            ->where('quiz_id', $quizId)
            ->whereNull('submitted_at') // Not completed
            ->first();
    }

    public function getCompletedCount(int $quizId): int {
        return Attempt::where('quiz_id', $quizId)
            ->whereNotNull('submitted_at')
            ->count();
    }

    public function getPassRate(int $quizId): float {
        $total = $this->getCompletedCount($quizId);
        if ($total === 0) return 0;

        $passed = Attempt::where('quiz_id', $quizId)
            ->where('is_passed', true)
            ->count();

        return ($passed / $total) * 100;
    }
}
```

**AnswerRepository.php** (6 methods)
```php
class AnswerRepository {
    public function getByAttempt(int $attemptId): Collection {
        return Answer::where('attempt_id', $attemptId)
            ->with('question')
            ->get();
    }

    public function getAverageScore(int $questionId): float {
        return Answer::where('question_id', $questionId)
            ->avg('marks_obtained') ?? 0;
    }

    public function getCorrectAnswerRate(int $questionId): float {
        $total = Answer::where('question_id', $questionId)->count();
        if ($total === 0) return 0;

        $correct = Answer::where('question_id', $questionId)
            ->where('is_correct', true)
            ->count();

        return ($correct / $total) * 100;
    }
}
```

### Benefits

✅ **Centralized Queries**: All data access in one place  
✅ **Easy Testing**: Mock repositories in unit tests  
✅ **Query Reusability**: Common queries defined once  
✅ **Database Agnostic**: Switch databases without changing services  

---

## 3. Service Layer: Business Logic

### Purpose
Orchestrate repositories and handlers to implement business rules.

### EvaluationService (Core Handler)

```php
class EvaluationService {
    public function __construct(
        private AnswerRepository $answerRepository,
        private QuestionTypeResolver $resolver,
    ) {}

    /**
     * Evaluate single answer (handler-agnostic)
     */
    public function evaluateAnswer(Question $question, mixed $answer): array {
        // 1. Get appropriate handler via resolver
        $handler = QuestionTypeResolver::resolve($question->type);

        // 2. Validate format
        if (!$handler->validate($answer)) {
            return ['is_correct' => false, 'marks_obtained' => 0];
        }

        // 3. Evaluate (handler knows the logic)
        $marks = $handler->evaluate($question, $answer);

        // 4. Return result
        return [
            'is_correct' => $marks === $question->marks,
            'marks_obtained' => $marks,
            'max_marks' => $question->marks,
            'formatted_answer' => $this->formatAnswer($answer, $question),
            'explanation' => $question->metadata['explanation'] ?? null,
        ];
    }

    /**
     * Evaluate entire attempt (batch processing)
     */
    public function evaluateAttempt(Attempt $attempt): array {
        $results = [];
        $totalMarks = 0;

        foreach ($attempt->answers as $answer) {
            $result = $this->evaluateAnswer(
                $answer->question,
                $answer->answer_value
            );

            // Update answer record
            $answer->update([
                'marks_obtained' => $result['marks_obtained'],
                'is_correct' => $result['is_correct'],
            ]);

            $results[] = $result;
            $totalMarks += $result['max_marks'];
        }

        // Calculate attempt scores
        $correctCount = count(array_filter($results, 
            fn($r) => $r['is_correct']));
        $totalScore = array_sum(array_column($results, 'marks_obtained'));
        $percentage = ($totalScore / $totalMarks) * 100;

        // Update attempt
        $attempt->update([
            'total_score' => $totalScore,
            'total_marks' => $totalMarks,
            'percentage' => $percentage,
            'is_passed' => $percentage >= $attempt->quiz->passing_percentage,
            'submitted_at' => now(),
        ]);

        return $results;
    }
}
```

**Key**: EvaluationService **never knows about specific question types**. It delegates entirely to handlers via the resolver.

### QuizAttemptService (Progression Management)

```php
class QuizAttemptService {
    public function startAttempt(Quiz $quiz, ?int $userId = null): Attempt {
        // Check for existing active attempt
        $active = $this->attemptRepository->getActiveAttempt($userId, $quiz->id);
        if ($active) {
            return $active; // Resume existing
        }

        // Create new attempt
        return Attempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $userId,
            'started_at' => now(),
        ]);
    }

    public function getCurrentQuestion(Attempt $attempt): ?Question {
        // Get first unanswered question
        $firstQuestion = $this->questionRepository->getFirst($attempt->quiz_id);

        if ($attempt->answers()->count() === 0) {
            return $firstQuestion; // No answers yet
        }

        // Get first unanswered
        $answeredIds = $attempt->answers->pluck('question_id')->toArray();
        return Question::where('quiz_id', $attempt->quiz_id)
            ->whereNotIn('id', $answeredIds)
            ->orderBy('order')
            ->first() ?? $firstQuestion;
    }

    public function getProgress(Attempt $attempt): array {
        $total = $attempt->quiz->questions()->count();
        $answered = $attempt->answers()->count();

        return [
            'total_questions' => $total,
            'answered_questions' => $answered,
            'unanswered_questions' => $total - $answered,
            'completion_percentage' => ($answered / $total) * 100,
            'can_submit' => $answered === $total && !$attempt->isCompleted(),
            'is_completed' => $attempt->isCompleted(),
        ];
    }
}
```

### QuestionService (Validation & Rendering)

```php
class QuestionService {
    public function validateQuestion(Question $question): array {
        $errors = [];

        // Basic validation
        if (empty($question->question_text)) {
            $errors[] = 'Question text is required';
        }

        if ($question->marks <= 0) {
            $errors[] = 'Marks must be greater than 0';
        }

        // Type-specific validation
        if ($question->hasOptions()) {
            $optionCount = $question->options()->count();
            if ($optionCount < 2) {
                $errors[] = 'Question must have at least 2 options';
            }

            $correctCount = $question->options()
                ->where('is_correct', true)->count();
            if ($correctCount === 0) {
                $errors[] = 'At least one option must be marked correct';
            }

            // Single choice: max 1 correct
            if ($question->type === 'single_choice' && $correctCount > 1) {
                $errors[] = 'Single choice questions can only have 1 correct answer';
            }
        } else {
            // Text/Number types need metadata
            if (empty($question->metadata['correct_answer'])) {
                $errors[] = 'Correct answer must be specified in metadata';
            }
        }

        return $errors;
    }

    public function renderQuestion(Question $question): array {
        $handler = QuestionTypeResolver::resolve($question->type);
        return $handler->renderData($question);
    }
}
```

---

## Data Flow: Quiz Attempt → Evaluation → Results

### Sequence Diagram

```
User Takes Quiz
    ↓
AttemptController::showQuestion()
    → QuizAttemptService::getCurrentQuestion()
    → QuestionRepository::getByQuiz()
    → Blade: attempt-question.blade.php (renderData from handler)
    ↓
User Submits Answer
    ↓
AttemptController::submitAnswer()
    → QuizAttemptService::submitAnswer()
    → Answer model created with answer_value (JSON)
    ↓
User Clicks "Submit Quiz"
    ↓
AttemptController::submit()
    → EvaluationService::evaluateAttempt()
    ├── For each Answer:
    │   → QuestionTypeResolver::resolve($type)
    │   → Handler::evaluate()
    │   → Answer updated with marks_obtained, is_correct
    └── Attempt updated with scores
    ↓
ResultController::show()
    → Blade: attempt-results.blade.php
    → Display scores, explanations, performance level
```

### Code Example: Full Flow

```php
// 1. START QUIZ
$attempt = $quizAttemptService->startAttempt($quiz, auth()->id());

// 2. SHOW QUESTION
$question = $quizAttemptService->getCurrentQuestion($attempt);
$rendered = $questionService->renderQuestion($question);
// Rendered includes handler-specific UI data

// 3. SUBMIT ANSWER
$answer = new Answer([
    'attempt_id' => $attempt->id,
    'question_id' => $question->id,
    'answer_value' => ['value' => $userInput], // JSON
    'max_marks' => $question->marks,
]);
$answer->save();

// 4. FINALIZE
$evaluationService->evaluateAttempt($attempt);

// 5. VIEW RESULTS
$results = [
    'attempt' => $attempt,           // Scores
    'answers' => $attempt->answers,  // User answers + evaluation
    'analysis' => $evaluationService->getPerformanceAnalysis($attempt),
];
```

---

## Database Schema Relationships

```
Quiz (1) ──────→ (M) Questions
  ├─ id                  ├─ id
  ├─ title              ├─ quiz_id
  ├─ is_published       ├─ type (strategy resolver key)
  ├─ passing_percentage ├─ metadata (JSON: type-specific config)
  └─ soft_deletes       └─ soft_deletes

Quiz (1) ──────→ (M) Attempts
  ├─ id          ├─ id
  └─ ...         ├─ quiz_id
                 ├─ submitted_at
                 └─ is_passed

Question (1) ──────→ (M) Options (for choice types)
    ├─ id                ├─ id
    ├─ type              ├─ question_id
    └─ ...               ├─ is_correct
                         └─ ...

Attempt (1) ──────→ (M) Answers
    ├─ id                    ├─ id
    ├─ total_score (SUM)    ├─ attempt_id
    ├─ total_marks (SUM)    ├─ question_id
    ├─ percentage (derived) ├─ answer_value (JSON: handler-specific)
    └─ is_passed            ├─ marks_obtained (from evaluation)
                            └─ is_correct (from evaluation)
```

---

## Extensibility Examples

### Example 1: Add Drag-and-Drop Type

```php
// 1. Create handler
class DragDropType implements QuestionTypeInterface {
    public function validate(mixed $answer): bool {
        // Answer: ['order' => [3, 1, 2]] — reordered item IDs
        return is_array($answer['order'] ?? null);
    }

    public function evaluate(Question $question, mixed $answer): int {
        $correct = $question->metadata['correct_order'];
        return $answer['order'] === $correct ? $question->marks : 0;
    }

    public function renderData(Question $question): array {
        return [
            'type' => 'drag_drop',
            'items' => $question->metadata['items'],
        ];
    }

    public function getDisplayName(): string {
        return 'Drag & Drop Ordering';
    }

    public function supportsPartialScoring(): bool {
        return false;
    }
}

// 2. Register
QuestionTypeResolver::register('drag_drop', DragDropType::class);

// 3. Update UI in Blade
@case('drag_drop')
    <div class="sortable-list">
        @foreach($renderedQuestion['items'] as $item)
            <div class="draggable">{{ $item }}</div>
        @endforeach
    </div>
@endcase

// ✅ Done! EvaluationService uses it automatically.
```

### Example 2: Add Matching Type

```php
class MatchingType implements QuestionTypeInterface {
    public function validate(mixed $answer): bool {
        // Answer: ['1' => 'A', '2' => 'B'] — question item ID => match
        return is_array($answer['matches'] ?? null);
    }

    public function evaluate(Question $question, mixed $answer): int {
        $correct = $question->metadata['correct_matches'];
        $selected = $answer['matches'] ?? [];

        $matchCount = 0;
        foreach ($correct as $qId => $correctMatch) {
            if (($selected[$qId] ?? null) === $correctMatch) {
                $matchCount++;
            }
        }

        // Partial scoring: reward correct matches
        return (int)($question->marks * ($matchCount / count($correct)));
    }

    public function supportsPartialScoring(): bool {
        return true;
    }
}
```

---

## Performance Considerations

### Query Optimization

**Eager Loading** (Prevent N+1 queries):
```php
// ❌ BAD
$quizzes = Quiz::all();
foreach ($quizzes as $quiz) {
    echo $quiz->questions()->count(); // N queries!
}

// ✅ GOOD
$quizzes = Quiz::with('questions', 'attempts')->get();
foreach ($quizzes as $quiz) {
    echo count($quiz->questions); // 0 extra queries
}
```

**Indexes**:
```sql
CREATE INDEX idx_quiz_id ON questions(quiz_id);
CREATE INDEX idx_attempt_id ON answers(attempt_id);
CREATE INDEX idx_user_id ON attempts(user_id);
CREATE INDEX idx_quiz_submitted ON attempts(quiz_id, submitted_at);
```

**Caching**:
```php
// Cache question types
$types = cache()->remember('question_types', 
    now()->addDay(), 
    fn() => QuestionTypeResolver::getAvailableTypes()
);

// Cache quiz statistics
cache()->forget("quiz_stats_{$quizId}"); // Invalidate after update
```

---

## Testing Strategy

### Unit Tests (Handler Logic)

```php
// BooleanTypeTest.php
public function test_evaluate_correct_answer() {
    $handler = new BooleanType();
    $question = $this->createMockQuestion(true, 1);
    $result = $handler->evaluate($question, ['value' => true]);
    $this->assertEqual($result, 1);
}
```

### Integration Tests (Service Layer)

```php
// EvaluationServiceTest.php
public function test_evaluate_attempt_calculates_scores() {
    $quiz = Quiz::factory()->create();
    $attempt = Attempt::factory()->for($quiz)->create();
    
    $evaluation = new EvaluationService(...);
    $evaluation->evaluateAttempt($attempt);
    
    $this->assertTrue($attempt->is_passed);
}
```

### Feature Tests (Full Flow)

```php
// AttemptFeatureTest.php
public function test_user_can_complete_quiz() {
    $response = $this->post('/quiz/1/attempt/start');
    $response->assertRedirect('/quiz/1/attempt/1/question/1');
    
    $this->post('/quiz/1/attempt/1/question/1', 
        ['answer' => 'true']);
    
    $response = $this->post('/quiz/1/attempt/1/submit');
    $response->assertRedirect('/quiz/1/attempt/1/results');
}
```

---

## Deployment Checklist

- [ ] Set `APP_DEBUG=false` in production
- [ ] Generate application key: `php artisan key:generate`
- [ ] Run migrations: `php artisan migrate`
- [ ] Configure MySQL with indexes
- [ ] Set up caching layer (Redis recommended)
- [ ] Configure file uploads path
- [ ] Enable HTTPS
- [ ] Set proper file permissions on `storage/`
- [ ] Set up automated backups
- [ ] Configure logging and error tracking

---

**This architecture enables the Dynamic Quiz System to scale from simple quizzes to enterprise assessment platforms without code modifications.**
