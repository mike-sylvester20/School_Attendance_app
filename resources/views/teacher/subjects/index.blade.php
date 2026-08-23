@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h1>My Subjects</h1>
            <p class="text-muted mb-0">Reference list of subjects assigned to you.</p>
        </div>
    </div>

    @if ($subjects->isEmpty())
        <div class="alert alert-info">
            You are not currently assigned to any subjects.
        </div>
    @else
        <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>Subject Name</th>
                    <th>Subject Code</th>
                    <th>Course</th>
                    <th>Faculty</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($subjects as $subject)
                    <tr>
                        <td>{{ $subject->name }}</td>
                        <td><code>{{ $subject->code }}</code></td>
                        <td>{{ $subject->course->name }} ({{ $subject->course->code }})</td>
                        <td>{{ $subject->course->faculty->name }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @endif

    <div class="mt-3">
        <a href="{{ route('teacher.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection
