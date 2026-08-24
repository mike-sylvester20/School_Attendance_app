@extends('layouts.app')
@section('content')
<div class="container"><div class="d-flex justify-content-between mb-4"><h1>Teachers</h1><a href="{{ route('admin.teachers.create') }}" class="btn btn-primary">Create Teacher</a></div>
@if (session('generated_credentials'))
<div class="alert alert-warning" role="alert"><h2 class="h5">Generated teacher credentials</h2><p class="mb-1"><strong>Email:</strong> {{ session('generated_credentials.email') }}</p><p class="mb-2"><strong>Password:</strong> <code>{{ session('generated_credentials.password') }}</code></p><p class="mb-0">Save these credentials - they won't be shown again.</p></div>
@endif
<div class="table-responsive"><table class="table table-striped"><thead><tr><th>Name</th><th>Email</th><th>Faculty</th><th>Status</th><th>Actions</th></tr></thead><tbody>@forelse ($teachers as $teacher)<tr><td><a href="{{ route('admin.teachers.show', $teacher) }}">{{ $teacher->user->first_name }} {{ $teacher->user->last_name }}</a></td><td>{{ $teacher->user->email }}</td><td>{{ $teacher->faculty->name }}</td><td>{{ $teacher->user->status->label() }}</td><td><a href="{{ route('admin.teachers.edit', $teacher) }}" class="btn btn-sm btn-secondary">Edit</a><form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete / Deactivate</button></form></td></tr>@empty<tr><td colspan="5">No teachers found.</td></tr>@endforelse</tbody></table></div>{{ $teachers->links() }}</div>
@endsection
