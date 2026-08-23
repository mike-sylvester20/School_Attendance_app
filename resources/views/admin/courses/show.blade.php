@extends('layouts.app')

@section('content')
<div class="container">
    <h1>{{ $course->name }}</h1>
    <dl class="row">
        <dt class="col-sm-3">Name</dt><dd class="col-sm-9">{{ $course->name }}</dd>
        <dt class="col-sm-3">Code</dt><dd class="col-sm-9">{{ $course->code }}</dd>
        <dt class="col-sm-3">Faculty</dt><dd class="col-sm-9">{{ $course->faculty->name }}</dd>
    </dl>
    <a href="{{ route('admin.courses.edit', $course) }}" class="btn btn-secondary">Edit</a>
    <a href="{{ route('admin.courses.index') }}" class="btn btn-outline-secondary">Back</a>
</div>
@endsection
