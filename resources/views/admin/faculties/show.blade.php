@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h1>{{ $faculty->name }}</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('admin.faculties.edit', $faculty) }}" class="btn btn-secondary">Edit</a>
            <a href="{{ route('admin.faculties.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </div>

    <dl class="row">
        <dt class="col-sm-3">Name</dt>
        <dd class="col-sm-9">{{ $faculty->name }}</dd>

        <dt class="col-sm-3">Code</dt>
        <dd class="col-sm-9">{{ $faculty->code }}</dd>

        <dt class="col-sm-3">Courses</dt>
        <dd class="col-sm-9">{{ $faculty->courses->count() }}</dd>

        <dt class="col-sm-3">Created</dt>
        <dd class="col-sm-9">{{ $faculty->created_at?->format('Y-m-d H:i') }}</dd>

        <dt class="col-sm-3">Updated</dt>
        <dd class="col-sm-9">{{ $faculty->updated_at?->format('Y-m-d H:i') }}</dd>
    </dl>
</div>
@endsection
