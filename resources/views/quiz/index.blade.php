@extends('quiz.layout')

@section('title', 'All Quizzes - Dynamic Quiz System')

@section('content')
<div class="container-main">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3"><i class="fas fa-list"></i> All Quizzes</h1>
        <a href="{{ route('quiz.create') }}" class="btn btn-primary btn-lg">
            <i class="fas fa-plus"></i> Create New Quiz
        </a>
    </div>

    <div class="mb-4">
        <ul class="nav nav-tabs">
            <li class="nav-item">
                <a class="nav-link {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('quiz.index', ['filter' => 'all']) }}">
                    All Quizzes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $filter === 'published' ? 'active' : '' }}" href="{{ route('quiz.index', ['filter' => 'published']) }}">
                    Published
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $filter === 'draft' ? 'active' : '' }}" href="{{ route('quiz.index', ['filter' => 'draft']) }}">
                    Drafts
                </a>
            </li>
        </ul>
    </div>

    @if($quizzes->count() > 0)
        <div class="row">
            @foreach($quizzes as $quiz)
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title">{{ $quiz->title }}</h5>
                                @if($quiz->is_published)
                                    <span class="badge badge-published">Published</span>
                                @else
                                    <span class="badge badge-draft">Draft</span>
                                @endif
                            </div>
                            <p class="card-text text-muted small">{{ Str::limit($quiz->description, 100) }}</p>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-question-circle"></i> {{ $quiz->total_questions }} Questions
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-clipboard-check"></i> {{ $quiz->attempts()->whereNotNull('submitted_at')->count() }} Attempts
                                </small>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar" style="width: {{ $quiz->attempts()->whereNotNull('submitted_at')->avg('percentage') ?? 0 }}%"></div>
                            </div>
                            <div class="btn-group w-100" role="group">
                                <a href="{{ route('quiz.edit', $quiz->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="{{ route('quiz.statistics', $quiz->id) }}" class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-chart-bar"></i> Stats
                                </a>
                                @if($quiz->is_published)
                                    <button class="btn btn-sm btn-outline-warning" onclick="unpublish({{ $quiz->id }})">
                                        <i class="fas fa-eye-slash"></i>
                                    </button>
                                @else
                                    <button class="btn btn-sm btn-outline-success" onclick="publish({{ $quiz->id }})">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <nav>
            {{ $quizzes->links('pagination::bootstrap-5') }}
        </nav>
    @else
        <div class="text-center py-5">
            <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc;"></i>
            <p class="text-muted mt-3">No quizzes found. <a href="{{ route('quiz.create') }}">Create one now!</a></p>
        </div>
    @endif
</div>

<form id="publishForm" method="POST" style="display: none;">
    @csrf
    <input type="hidden" id="quizId" name="quizId">
</form>

@endsection

@section('scripts')
<script>
function publish(quizId) {
    if (confirm('Publish this quiz?')) {
        fetch(`/quiz/${quizId}/publish`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        }).then(() => location.reload());
    }
}

function unpublish(quizId) {
    if (confirm('Unpublish this quiz?')) {
        fetch(`/quiz/${quizId}/unpublish`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        }).then(() => location.reload());
    }
}
</script>
@endsection
