@extends('quiz.layout')

@section('title', isset($quiz) ? 'Edit Quiz' : 'Create Quiz')

@section('content')
<div class="container-main">
    <h1 class="h3 mb-4">
        @if(isset($quiz))
            <i class="fas fa-edit"></i> Edit Quiz: {{ $quiz->title }}
        @else
            <i class="fas fa-plus-circle"></i> Create New Quiz
        @endif
    </h1>

    <form action="{{ isset($quiz) ? route('quiz.update', $quiz->id) : route('quiz.store') }}" method="POST">
        @csrf
        @if(isset($quiz))
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Quiz Details</h5>
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Quiz Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                   id="title" name="title" value="{{ $quiz->title ?? old('title') }}" required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" name="description" rows="4">{{ $quiz->description ?? old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="passing_percentage" class="form-label">Passing Percentage (%)</label>
                                <input type="number" class="form-control @error('passing_percentage') is-invalid @enderror" 
                                       id="passing_percentage" name="passing_percentage" min="0" max="100" 
                                       value="{{ $quiz->passing_percentage ?? old('passing_percentage', 50) }}">
                                @error('passing_percentage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label d-block">Show Results Immediately</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="show_results" name="show_results_immediately" 
                                           value="1" {{ (isset($quiz) && $quiz->show_results_immediately) || old('show_results_immediately') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="show_results">
                                        Show results right after submission
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(isset($quiz))
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-question-circle"></i> Questions
                            </h5>
                        </div>
                        <div class="card-body">
                            <button type="button" class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
                                <i class="fas fa-plus"></i> Add Question
                            </button>

                            @if($quiz->questions->count() > 0)
                                <div id="questionsList">
                                    @foreach($quiz->questions as $question)
                                        <div class="question-card" data-question-id="{{ $question->id }}">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1">Q{{ $loop->iteration }}: {{ Str::limit($question->question_text, 80) }}</h6>
                                                    <small class="text-muted">
                                                        Type: <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $question->type)) }}</span>
                                                        Marks: <span class="badge bg-warning">{{ $question->marks }}</span>
                                                    </small>
                                                </div>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary" onclick="editQuestion({{ $question->id }})">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger" onclick="deleteQuestion({{ $question->id }})">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> No questions yet. Add one to get started!
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 100px;">
                    <div class="card-body">
                        <h5 class="card-title">Summary</h5>
                        @if(isset($quiz))
                            <div class="mb-3">
                                <small class="text-muted d-block">Status</small>
                                @if($quiz->is_published)
                                    <span class="badge badge-published">Published</span>
                                @else
                                    <span class="badge badge-draft">Draft</span>
                                @endif
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block">Total Questions</small>
                                <strong>{{ $quiz->questions->count() }}</strong>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block">Total Marks</small>
                                <strong>{{ $quiz->questions->sum('marks') }}</strong>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block">Attempts</small>
                                <strong>{{ $quiz->attempts()->count() }}</strong>
                            </div>
                            <hr>
                            @if(!$quiz->is_published && $quiz->questions->count() > 0)
                                <form action="{{ route('quiz.publish', $quiz->id) }}" method="POST" class="d-grid">
                                    @csrf
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check"></i> Publish Quiz
                                    </button>
                                </form>
                            @endif
                        @endif
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@if(isset($quiz))
    <!-- Add Question Modal -->
    <div class="modal fade" id="addQuestionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="{{ route('question.store', $quiz->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Question</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="type" class="form-label">Question Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="">Select a type...</option>
                                <option value="boolean">True/False</option>
                                <option value="single_choice">Single Choice</option>
                                <option value="multiple_choice">Multiple Choice</option>
                                <option value="number">Number Input</option>
                                <option value="text">Text Input</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="question_text" class="form-label">Question Text <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="question_text" name="question_text" rows="3" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="marks" class="form-label">Marks</label>
                                <input type="number" class="form-control" id="marks" name="marks" value="1" min="1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="image_url" class="form-label">Image Upload</label>
                                <input type="file" class="form-control" id="image_url" name="image_url" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Question</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@endsection

@section('scripts')
<script>
function deleteQuestion(questionId) {
    if (confirm('Delete this question?')) {
        fetch(`/quiz/{{ $quiz->id ?? 0 }}/question/${questionId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        }).then(response => {
            if (response.ok) location.reload();
        });
    }
}
</script>
@endsection
