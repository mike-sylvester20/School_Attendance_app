@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col"><h1>Teacher-Subject Assignments</h1></div>
        <div class="col-auto">
            <a href="{{ route('admin.teacher-subjects.create') }}" class="btn btn-primary">+ Assign Teacher</a>
        </div>
    </div>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Teacher</th><th>Subject</th><th>Course</th><th>Faculty</th><th>Created</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($assignments as $assignment)
                <tr>
                    <td>{{ $assignment->teacher->user->first_name }} {{ $assignment->teacher->user->last_name }}</td>
                    <td>{{ $assignment->subject->name }}</td>
                    <td>{{ $assignment->subject->course->name }}</td>
                    <td>{{ $assignment->subject->course->faculty->name }}</td>
                    <td>{{ $assignment->created_at?->format('Y-m-d H:i') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.teacher-subjects.destroy', $assignment) }}" style="display: inline;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" data-confirmation-title="Remove assignment" data-confirmation-message="Are you sure you want to remove this assignment?">Remove</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No assignments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
