@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h1>Teacher Dashboard</h1>
        </div>
    </div>

    <!-- Teacher Profile Card -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Profile</h5>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>Name:</strong> {{ $teacher->user->first_name }} {{ $teacher->user->last_name }}
                    </p>
                    <p class="mb-2">
                        <strong>Staff Number:</strong> {{ $teacher->staff_number }}
                    </p>
                    <p class="mb-0">
                        <strong>Faculty:</strong> {{ $teacher->faculty->name }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <a href="{{ route('teacher.subjects') }}" class="teacher-summary-card teacher-summary-card--subjects card h-100 text-decoration-none text-reset">
                                <div class="card-body h-100">
                                    <p class="mb-2">
                                        <strong>Assigned Subjects:</strong>
                                    </p>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="badge bg-primary" style="font-size: 1.1rem;">{{ $subjectCount }}</span>
                                    </div>
                                    <div class="teacher-summary-card__subjects">
                                        @foreach ($assignedSubjects->take(3) as $subject)
                                            <span class="teacher-summary-card__subject">{{ $subject->name }}</span>
                                        @endforeach
                                        @if ($assignedSubjects->count() > 3)
                                            <span class="teacher-summary-card__subject teacher-summary-card__subject--muted">+{{ $assignedSubjects->count() - 3 }} more</span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('teacher.sessions.index') }}" class="teacher-summary-card card h-100 text-decoration-none text-reset">
                                <div class="card-body h-100">
                                    <p class="mb-0">
                                        <strong>Upcoming Sessions:</strong><br>
                                        <span class="badge bg-success" style="font-size: 1.2rem;">{{ $upcomingSessionCount }}</span>
                                    </p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <a href="{{ route('teacher.sessions.index') }}" class="card text-decoration-none text-reset h-100">
                <div class="card-body"><h2 class="h5">Sessions needing approval</h2><span class="badge bg-warning text-dark" style="font-size: 1.2rem;">{{ $pendingVerificationCount }}</span><p class="text-muted mb-0 mt-2">Pending verification or approval.</p></div>
            </a>
        </div>
    </div>
</div>
@endsection
