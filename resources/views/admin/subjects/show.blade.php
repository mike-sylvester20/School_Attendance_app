@extends('layouts.app')

@section('content')
<div class="container">
    <h1>{{ $subject->name }}</h1>
    <dl class="row">
        <dt class="col-sm-3">Name</dt><dd class="col-sm-9">{{ $subject->name }}</dd>
        <dt class="col-sm-3">Code</dt><dd class="col-sm-9">{{ $subject->code }}</dd>
        <dt class="col-sm-3">Course</dt><dd class="col-sm-9">{{ $subject->course->name }}</dd>
        <dt class="col-sm-3">Faculty</dt><dd class="col-sm-9">{{ $subject->course->faculty->name }}</dd>
    </dl>
    <a href="{{ route('admin.subjects.edit', $subject) }}" class="btn btn-secondary">Edit</a>
    <a href="{{ route('admin.subjects.index') }}" class="btn btn-outline-secondary">Back</a>
</div>
@endsection
