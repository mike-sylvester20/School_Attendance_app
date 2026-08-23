@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h1>Courses</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('admin.courses.create') }}" class="btn btn-primary">+ Create Course</a>
        </div>
    </div>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Faculty</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($courses as $course)
                <tr>
                    <td><a href="{{ route('admin.courses.show', $course) }}">{{ $course->name }}</a></td>
                    <td>{{ $course->code }}</td>
                    <td>{{ $course->faculty->name }}</td>
                    <td>{{ $course->created_at?->format('Y-m-d H:i') }}</td>
                    <td>
                        <a href="{{ route('admin.courses.edit', $course) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form method="POST" action="{{ route('admin.courses.destroy', $course) }}" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" data-confirmation-title="Delete course" data-confirmation-message="Are you sure you want to delete this course?">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No courses found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
