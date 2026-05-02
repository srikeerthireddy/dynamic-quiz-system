# Dynamic Quiz System

A production-grade, extensible quiz application built with Laravel 13 and PHP 8.5+. Features a robust question type system based on the **Strategy Pattern** that allows seamless addition of new question types without modifying existing code.

## Key Features

- ✅ **5 Built-in Question Types**: Boolean, Single Choice, Multiple Choice, Number Input, Text Input
- ✅ **Strategy Pattern Architecture**: Zero if-else logic for question handling
- ✅ **Extensible Design**: Add new question types without touching existing code
- ✅ **Repository Pattern**: Clean data abstraction layer
- ✅ **Service Layer**: Isolated business logic
- ✅ **Type-Safe Evaluation**: Handler-based scoring with support for partial scoring
- ✅ **Responsive UI**: Bootstrap 5.3 with real-time feedback
- ✅ **Progress Tracking**: Attempt management with detailed analytics
- ✅ **Soft Deletes**: Safe removal of quizzes and questions
- ✅ **JSON Flexibility**: Metadata and answer storage for type-specific data

## Technology Stack

- **Framework**: Laravel 13.7.0
- **PHP**: 8.5.5+
- **Database**: MySQL 8.0+ (configured, migrations ready)
- **Frontend**: Bootstrap 5.3.0, Font Awesome 6.4
- **Testing**: PHPUnit 11.0+
- **Build Tool**: Vite

## Project Structure

```
app/
├── Http/Controllers/QuizSystem/     # 4 controllers, 33 endpoints
├── Models/                           # 5 models with relationships
├── Repositories/                     # 4 repositories, 95+ methods
├── Services/                         # 5 services, 50+ methods
└── QuestionTypes/                    # Strategy pattern handlers

database/
├── migrations/                       # 5 table schemas
├── factories/                        # User factory
└── seeders/                          # DatabaseSeeder

resources/views/quiz/                 # 6 Blade templates

tests/
├── Unit/QuestionTypes/              # 2+ handler tests
└── QuestionTypeResolverTest.php      # Resolver tests

routes/web.php                        # 33 quiz routes
```

## Installation & Setup

### Prerequisites
- PHP 8.5+
- Composer
- MySQL 8.0+
- Git

### Step 1: Clone Repository
```bash
cd c:\Users\srike\dynamic-quiz-system
composer install
```

### Step 2: Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Configure your `.env` file:
```env
APP_NAME="Dynamic Quiz System"
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quiz_system
DB_USERNAME=root
DB_PASSWORD=
```

### Step 3: Database Setup
```bash
# Create database
php artisan migrate

# Optional: Seed sample data
php artisan db:seed
```

### Step 4: Run Development Server
```bash
php artisan serve
```

Access the application at `http://localhost:8000/quiz`

## Usage

### Create a Quiz
1. Navigate to **Create Quiz** button
2. Fill quiz metadata (title, description, passing percentage)
3. Click **Add Question** to insert questions
4. Select question type from dropdown:
   - **True/False**: Boolean answers
   - **Single Choice**: One correct option from many
   - **Multiple Choice**: Multiple correct options
   - **Number Input**: Numeric answers with tolerance
   - **Text Input**: Short text or essay responses
5. Configure question-specific settings (options, correct answers, marks)
6. Click **Publish Quiz** when ready

### Take a Quiz
1. Select a published quiz from the dashboard
2. Answer questions sequentially using type-specific UI
3. Progress bar shows completion status
4. Submit quiz to view results
5. Review answers with explanations and performance analysis

### View Analytics
- Click **Statistics** on any quiz to see:
  - Total attempts and completion rate
  - Average score and pass rate
  - Detailed attempt history
  - User performance trends

## API Endpoints

### Quiz Management (11 endpoints)
- `GET /quiz` — List all quizzes
- `POST /quiz` — Create quiz
- `GET /quiz/{id}/edit` — Edit form
- `PUT /quiz/{id}` — Update quiz
- `DELETE /quiz/{id}` — Delete quiz
- `POST /quiz/{id}/publish` — Publish quiz
- `POST /quiz/{id}/unpublish` — Unpublish quiz
- `POST /quiz/{id}/duplicate` — Clone quiz
- `GET /quiz/{id}/statistics` — View statistics
- `GET /quiz/types` — List question types

### Question Management (8 endpoints)
- `POST /quiz/{quizId}/question` — Add question
- `PUT /quiz/question/{questionId}` — Update question
- `DELETE /quiz/question/{questionId}` — Delete question
- `POST /quiz/{quizId}/question/{questionId}/option` — Add option
- `DELETE /quiz/question/option/{optionId}` — Delete option
- `POST /quiz/{quizId}/question/reorder` — Reorder questions
- `GET /quiz/question/{questionId}/statistics` — Question stats
- `GET /quiz/question/{questionId}/validate` — Validate question

### Quiz Attempt (6 endpoints)
- `GET /quiz/{quizId}/attempt/start` — Start attempt
- `GET /quiz/{quizId}/attempt/{attemptId}/question/{questionId}` — Display question
- `POST /quiz/{quizId}/attempt/{attemptId}/question/{questionId}` — Submit answer
- `POST /quiz/{quizId}/attempt/{attemptId}/submit` — Finalize attempt
- `POST /quiz/{quizId}/attempt/{attemptId}/abandon` — Abandon attempt
- `GET /quiz/{quizId}/attempt/{attemptId}/progress` — Get progress

### Results & Analytics (6 endpoints)
- `GET /quiz/{quizId}/attempt/{attemptId}/results` — View results
- `GET /quiz/{quizId}/results/{attemptId}/answer/{questionId}` — Answer details
- `GET /quiz/{quizId}/results/{attemptId}/export-pdf` — Export PDF
- `GET /quiz/{quizId}/analytics` — Admin dashboard
- `GET /quiz/{quizId}/leaderboard` — Top scores

## Database Schema

### quizzes
- `id`, `title`, `description`, `is_published`, `passing_percentage`, `show_results_immediately`, `timestamps`, `soft_deletes`

### questions
- `id`, `quiz_id`, `type` (boolean|single_choice|multiple_choice|number|text), `question_text`, `marks`, `order`, `metadata` (JSON), `image_url`, `video_url`, `timestamps`, `soft_deletes`

### options
- `id`, `question_id`, `option_text` (nullable), `image_url` (nullable), `is_correct`, `order`, `timestamps`

### attempts
- `id`, `quiz_id`, `user_id` (nullable), `user_email`, `total_score`, `total_marks`, `percentage`, `is_passed`, `started_at`, `submitted_at`, `time_taken_seconds`, `timestamps`

### answers
- `id`, `attempt_id`, `question_id`, `answer_value` (JSON), `marks_obtained`, `max_marks`, `is_correct`, `explanation`, `timestamps`
- **Unique**: `(attempt_id, question_id)`

## Testing

Run unit tests:
```bash
php artisan test

# Run specific test file
php artisan test tests/Unit/QuestionTypes/BooleanTypeTest.php

# Run with coverage
php artisan test --coverage
```

**Test Coverage**:
- ✅ BooleanType: Validation, evaluation, edge cases
- ✅ MultipleChoiceType: All-or-nothing scoring, partial selection
- ✅ QuestionTypeResolver: Handler registration, extensibility
- ✅ Answer validation and submission flows

## Design Decisions

### Strategy Pattern for Question Types
Instead of switch/case statements, each question type is a separate handler implementing `QuestionTypeInterface`:

```php
// Handler contract (interface)
public function validate(mixed $answer): bool
public function evaluate(Question $question, mixed $answer): int
public function renderData(Question $question): array
public function getDisplayName(): string
public function supportsPartialScoring(): bool
```

**Benefits**:
- Add new question type without modifying existing code
- Each handler is independently testable
- Easy to extend capabilities (partial scoring, custom validation)
- Zero runtime conditionals

### Repository Pattern
Clean abstraction between models and business logic:

```php
QuizRepository::all()          // Get all quizzes
QuestionRepository::getByQuiz() // Questions for quiz
AttemptRepository::getByUser()  // User's attempts
AnswerRepository::getByAttempt() // Answers in attempt
```

### Service Layer
Business logic isolated from HTTP concerns:

```php
EvaluationService::evaluateAttempt()  // Score calculation
QuizService::publishQuiz()             // Validation & state
QuizAttemptService::startAttempt()     // Progress tracking
```

## Adding a New Question Type

1. **Create Handler** (`app/QuestionTypes/Types/YourType.php`):
```php
class YourType implements QuestionTypeInterface {
    public function validate(mixed $answer): bool { ... }
    public function evaluate(Question $question, mixed $answer): int { ... }
    public function renderData(Question $question): array { ... }
    public function getDisplayName(): string { ... }
    public function supportsPartialScoring(): bool { ... }
}
```

2. **Register Handler** in `QuestionTypeResolver::$handlers`:
```php
'your_type' => YourType::class,
```

3. **No other code changes needed!** EvaluationService automatically uses the new handler via the resolver.

4. **Add UI** in `resources/views/quiz/attempt-question.blade.php`:
```blade
@case('your_type')
    <!-- Custom rendering -->
@endcase
```

## Common Issues & Solutions

| Issue | Solution |
|-------|----------|
| "Could not find driver" (MySQL) | Install PHP PDO MySQL extension: `php -m \| grep pdo` |
| 419 Token Mismatch | Ensure `@csrf` in all forms |
| Soft delete queries return deleted records | Use `->withoutTrashed()` |
| Question type not appearing | Check `QuestionTypeResolver::$handlers` mapping |
| PDF export not working | Install mPDF: `composer require mpdf/mpdf` |

## Performance Optimization

- Database indexes on `quiz_id`, `attempt_id`, `user_id`
- Eager loading: `with('questions', 'options')` to avoid N+1 queries
- Pagination: 15 items per page for large datasets
- JSON field indexes for metadata queries
- Query caching via Laravel's cache system

## Security Features

- CSRF protection on all forms (`@csrf`)
- SQL injection prevention via Eloquent ORM
- XSS protection via Blade escaping (`{{ }}`)
- Soft deletes prevent data loss
- User authentication ready (User model included)
- Input validation on all endpoints

## License

This project is provided as-is for educational and production use.

## Support & Documentation

- **ARCHITECTURE.md** — Deep dive into design patterns and data flow
- **AI_USAGE.md** — Development notes and improvements
- **PHPUnit Tests** — Run `php artisan test` for verification

---

**Built with ❤️ following SOLID principles and design patterns**

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
