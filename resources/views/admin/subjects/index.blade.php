@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col"><h1>Subjects</h1></div>
        <div class="col-auto">
            <a href="{{ route('admin.subjects.create') }}" class="btn btn-primary">+ Create Subject</a>
        </div>
    </div>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Name</th><th>Code</th><th>Course</th><th>Faculty</th><th>Created</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($subjects as $subject)
                <tr>
                    <td><a href="{{ route('admin.subjects.show', $subject) }}">{{ $subject->name }}</a></td>
                    <td>{{ $subject->code }}</td>
                    <td>{{ $subject->course->name }}</td>
                    <td>{{ $subject->course->faculty->name }}</td>
                    <td>{{ $subject->created_at?->format('Y-m-d H:i') }}</td>
                    <td>
                        <a href="{{ route('admin.subjects.edit', $subject) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}" style="display: inline;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" data-confirmation-title="Delete subject" data-confirmation-message="Are you sure you want to delete this subject?">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No subjects found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
