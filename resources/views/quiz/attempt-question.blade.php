@extends('quiz.layout')

@section('title', 'Take Quiz - ' . $quiz->title)

@section('content')
<div class="row">
    <div class="col-lg-3">
        <div class="card sticky-top" style="top: 100px;">
            <div class="card-body">
                <h6 class="card-title">Progress</h6>
                <div class="progress mb-3" style="height: 25px;">
                    <div class="progress-bar" role="progressbar" style="width: {{ $progress['completion_percentage'] }}%">
                        {{ round($progress['completion_percentage']) }}%
                    </div>
                </div>
                <small class="text-muted d-block mb-3">
                    {{ $progress['answered_questions'] }} of {{ $progress['total_questions'] }} answered
                </small>

                <div class="mb-3">
                    <small class="text-muted d-block">Questions</small>
                    <div class="list-group list-group-sm">
                        @foreach($quiz->questions as $q)
                            <a href="{{ route('attempt.question', ['quizId' => $quiz->id, 'attemptId' => $attempt->id, 'questionId' => $q->id]) }}"
                               class="list-group-item list-group-item-action {{ $q->id === $question->id ? 'active' : '' }}"
                               style="border-radius: 5px; margin-bottom: 5px;">
                                <small>Q{{ $loop->index + 1 }}</small>
                                @if($attempt->answers()->where('question_id', $q->id)->exists())
                                    <i class="fas fa-check text-success float-end"></i>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                @if($progress['can_submit'])
                    <form action="{{ route('attempt.submit', [$quiz->id, $attempt->id]) }}" method="POST" class="d-grid">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-check"></i> Submit Quiz
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="container-main">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>{{ $question->question_text }}</h2>
                    <small class="text-muted">
                        Question {{ $question->order }} of {{ $progress['total_questions'] }} | Marks: {{ $question->marks }}
                    </small>
                </div>
            </div>

            @if($question->image_url)
                <div class="mb-4">
                    <img src="{{ $question->image_url }}" alt="Question" class="img-fluid rounded" style="max-height: 300px;">
                </div>
            @endif

            @if($question->video_url)
                <div class="mb-4">
                    <div class="ratio ratio-16x9">
                        <iframe src="{{ $question->video_url }}" allowfullscreen></iframe>
                    </div>
                </div>
            @endif

            <form id="answerForm" action="{{ route('attempt.submit-answer', [$quiz->id, $attempt->id, $question->id]) }}" method="POST">
                @csrf
                
                @switch($question->type)
                    @case('boolean')
                        <div class="row">
                            <div class="col-md-6">
                                <div class="answer-option {{ $existingAnswer && $existingAnswer->answer_value['value'] ? 'selected' : '' }}"
                                     onclick="selectBoolean(true)">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="answer" value="1" id="true_option"
                                               {{ $existingAnswer && $existingAnswer->answer_value['value'] ? 'checked' : '' }}>
                                        <label class="form-check-label" for="true_option">
                                            <strong>True</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="answer-option {{ $existingAnswer && !$existingAnswer->answer_value['value'] ? 'selected' : '' }}"
                                     onclick="selectBoolean(false)">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="answer" value="0" id="false_option"
                                               {{ $existingAnswer && !$existingAnswer->answer_value['value'] ? 'checked' : '' }}>
                                        <label class="form-check-label" for="false_option">
                                            <strong>False</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @break

                    @case('single_choice')
                    @case('multiple_choice')
                        @php
                            $selectedIds = $existingAnswer ? (array)$existingAnswer->answer_value['value'] : [];
                        @endphp
                        @foreach($renderedQuestion['options'] as $option)
                            <div class="answer-option {{ in_array($option['id'], $selectedIds) ? 'selected' : '' }}"
                                 onclick="toggleOption({{ $option['id'] }}, '{{ $question->type }}')">
                                <div class="form-check">
                                    <input class="form-check-input option-checkbox" type="{{ $question->type === 'multiple_choice' ? 'checkbox' : 'radio' }}"
                                           name="{{ $question->type === 'multiple_choice' ? 'answer[]' : 'answer' }}" 
                                           value="{{ $option['id'] }}" id="option_{{ $option['id'] }}"
                                           {{ in_array($option['id'], $selectedIds) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="option_{{ $option['id'] }}">
                                        @if($option['image_url'])
                                            <img src="{{ $option['image_url'] }}" alt="Option" style="max-height: 50px; margin-right: 10px;">
                                        @endif
                                        {{ $option['text'] ?? 'Image Option' }}
                                    </label>
                                </div>
                            </div>
                        @endforeach
                        @break

                    @case('number')
                        <input type="number" class="form-control form-control-lg" name="answer" 
                               placeholder="{{ $renderedQuestion['placeholder'] ?? 'Enter a number' }}"
                               step="{{ $renderedQuestion['step'] ?? 'any' }}"
                               min="{{ $renderedQuestion['min'] ?? '' }}"
                               max="{{ $renderedQuestion['max'] ?? '' }}"
                               value="{{ $existingAnswer->answer_value['value'] ?? '' }}"
                               required>
                        @break

                    @case('text')
                        @if(($renderedQuestion['rows'] ?? 1) > 1)
                            <textarea class="form-control form-control-lg" name="answer" rows="{{ $renderedQuestion['rows'] ?? 3 }}"
                                      placeholder="{{ $renderedQuestion['placeholder'] ?? 'Enter your answer' }}"
                                      required>{{ $existingAnswer->answer_value['value'] ?? '' }}</textarea>
                        @else
                            <input type="text" class="form-control form-control-lg" name="answer"
                                   placeholder="{{ $renderedQuestion['placeholder'] ?? 'Enter your answer' }}"
                                   value="{{ $existingAnswer->answer_value['value'] ?? '' }}"
                                   maxlength="{{ $renderedQuestion['max_length'] ?? '' }}"
                                   required>
                        @endif
                        @break
                @endswitch

                <div class="d-flex justify-content-between mt-5">
                    @if($prevQuestion)
                        <a href="{{ route('attempt.question', [$quiz->id, $attempt->id, $prevQuestion->id]) }}" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left"></i> Previous
                        </a>
                    @else
                        <div></div>
                    @endif

                    <button type="submit" class="btn btn-primary">
                        Save Answer <i class="fas fa-arrow-right"></i>
                    </button>

                    @if($nextQuestion)
                        <a href="{{ route('attempt.question', [$quiz->id, $attempt->id, $nextQuestion->id]) }}" class="btn btn-outline-primary ms-2">
                            Next <i class="fas fa-arrow-right"></i>
                        </a>
                    @else
                        <div></div>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
function selectBoolean(value) {
    document.getElementById(value ? 'true_option' : 'false_option').checked = true;
    submitAnswer();
}

function toggleOption(optionId, type) {
    const checkbox = document.getElementById(`option_${optionId}`);
    checkbox.checked = !checkbox.checked;
    
    if (type === 'single_choice') {
        document.querySelectorAll('.option-checkbox').forEach(cb => {
            if (cb.value !== optionId.toString()) cb.checked = false;
        });
    }
    
    submitAnswer();
}

function submitAnswer() {
    document.getElementById('answerForm').submit();
}
</script>
@endsection
