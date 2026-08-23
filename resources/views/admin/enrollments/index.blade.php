@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col"><h1>Student Enrollments</h1></div>
        <div class="col-auto">
            <a href="{{ route('admin.enrollments.create') }}" class="btn btn-primary">+ Enroll Student</a>
        </div>
    </div>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Student</th><th>Subject</th><th>Course</th><th>Created</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($enrollments as $enrollment)
                <tr>
                    <td>{{ $enrollment->student->user->first_name }} {{ $enrollment->student->user->last_name }}</td>
                    <td>{{ $enrollment->subject->name }}</td>
                    <td>{{ $enrollment->subject->course->name }}</td>
                    <td>{{ $enrollment->created_at?->format('Y-m-d H:i') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.enrollments.destroy', $enrollment) }}" style="display: inline;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" data-confirmation-title="Remove enrollment" data-confirmation-message="Are you sure you want to remove this enrollment?">Remove</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No enrollments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
