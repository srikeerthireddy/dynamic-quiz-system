@extends('quiz.layout')

@section('title', 'Statistics - ' . $quiz->title)

@section('content')
<div class="container-main">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3"><i class="fas fa-chart-bar"></i> Quiz Statistics: {{ $quiz->title }}</h1>
        <a href="{{ route('quiz.edit', $quiz->id) }}" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Back to Quiz
        </a>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="score-display">{{ $stats['total_attempts'] }}</div>
                    <small class="text-muted">Total Attempts</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="score-display">{{ round($stats['average_score'], 1) }}</div>
                    <small class="text-muted">Average Score</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="score-display">{{ round($stats['pass_rate'], 1) }}%</div>
                    <small class="text-muted">Pass Rate</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="score-display">{{ $stats['completed_attempts'] }}</div>
                    <small class="text-muted">Completed</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Recent Attempts</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attempts as $attempt)
                        <tr>
                            <td>{{ $attempt->user?->name ?? $attempt->user_email ?? 'Guest' }}</td>
                            <td>{{ $attempt->total_score }}/{{ $attempt->total_marks }}</td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar {{ $attempt->percentage >= 50 ? 'bg-success' : 'bg-danger' }}" 
                                         style="width: {{ $attempt->percentage }}%">
                                        {{ round($attempt->percentage, 1) }}%
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($attempt->is_passed)
                                    <span class="badge badge-passed">Passed</span>
                                @else
                                    <span class="badge badge-failed">Failed</span>
                                @endif
                            </td>
                            <td><small>{{ $attempt->submitted_at->format('M d, Y H:i') }}</small></td>
                            <td>
                                <a href="{{ route('attempt.results', [$quiz->id, $attempt->id]) }}" 
                                   class="btn btn-sm btn-outline-primary">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No attempts yet</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-light">
            {{ $attempts->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@endsection
