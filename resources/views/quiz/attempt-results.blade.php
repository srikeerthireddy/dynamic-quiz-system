@extends('quiz.layout')

@section('title', 'Quiz Results - ' . $quiz->title)

@section('content')
<div class="container-main">
    <div class="text-center mb-5">
        <h1 class="display-4 mb-3">
            <i class="fas fa-{{ $attempt->is_passed ? 'check-circle text-success' : 'times-circle text-danger' }}"></i>
        </h1>
        <h2 class="mb-2">{{ $attempt->is_passed ? 'Quiz Passed!' : 'Quiz Failed' }}</h2>
        <p class="text-muted">{{ $attempt->performance_level }}</p>
    </div>

    <div class="row mb-5">
        <div class="col-md-3 text-center">
            <div class="card border-0 bg-light">
                <div class="card-body">
                    <div class="score-display">{{ $attempt->total_score }}</div>
                    <small class="text-muted">out of {{ $attempt->total_marks }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 text-center">
            <div class="card border-0 bg-light">
                <div class="card-body">
                    <div class="score-display">{{ round($attempt->percentage, 1) }}%</div>
                    <small class="text-muted">Percentage</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 text-center">
            <div class="card border-0 bg-light">
                <div class="card-body">
                    <div class="score-display">{{ $analysis['correct_answers'] }}</div>
                    <small class="text-muted">Correct Answers</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 text-center">
            <div class="card border-0 bg-light">
                <div class="card-body">
                    <div class="score-display">{{ $attempt->time_readable }}</div>
                    <small class="text-muted">Time Taken</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-4">Answer Breakdown</h5>
            
            @foreach($answers as $answer)
                <div class="card mb-3 answer-review-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="card-title">Q{{ $loop->index + 1 }}: {{ Str::limit($answer->question->question_text, 100) }}</h6>
                            <span class="badge {{ $answer->is_correct ? 'badge-passed' : 'badge-failed' }}">
                                {{ $answer->is_correct ? 'Correct' : 'Incorrect' }}
                            </span>
                        </div>
                        
                        <small class="text-muted d-block mb-2">
                            Type: {{ ucfirst(str_replace('_', ' ', $answer->question->type)) }} | 
                            Marks: {{ $answer->marks_obtained }}/{{ $answer->max_marks }}
                        </small>

                        <div class="mt-3">
                            <strong>Your Answer:</strong>
                            <p class="mb-0">{{ $answer->formatted_answer }}</p>
                        </div>

                        @if(!$answer->is_correct && $answer->explanation)
                            <div class="mt-3 alert alert-info">
                                <strong>Explanation:</strong>
                                <p class="mb-0">{{ $answer->explanation }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <a href="{{ route('quiz.index') }}" class="btn btn-outline-primary w-100">
                <i class="fas fa-arrow-left"></i> Back to Quizzes
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('attempt.start', $quiz->id) }}" class="btn btn-primary w-100">
                <i class="fas fa-redo"></i> Retake Quiz
            </a>
        </div>
    </div>
</div>

@endsection

@section('styles')
<style>
.answer-review-card {
    border-left: 4px solid #ccc;
    transition: all 0.3s;
}
.answer-review-card:hover {
    border-left-color: var(--primary);
}
</style>
@endsection
