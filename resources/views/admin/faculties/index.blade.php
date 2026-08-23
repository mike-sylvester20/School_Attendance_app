@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h1>Faculties</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('admin.faculties.create') }}" class="btn btn-primary">+ Create Faculty</a>
        </div>
    </div>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($faculties as $faculty)
                <tr>
                    <td><a href="{{ route('admin.faculties.show', $faculty) }}">{{ $faculty->name }}</a></td>
                    <td>{{ $faculty->code }}</td>
                    <td>{{ $faculty->created_at?->format('Y-m-d H:i') }}</td>
                    <td>
                        <a href="{{ route('admin.faculties.edit', $faculty) }}" class="btn btn-sm btn-secondary">Edit</a>
                        <form method="POST" action="{{ route('admin.faculties.destroy', $faculty) }}" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" data-confirmation-title="Delete faculty" data-confirmation-message="Are you sure you want to delete this faculty?">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No faculties found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
