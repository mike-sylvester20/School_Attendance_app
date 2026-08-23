@extends('layouts.app')
@section('content')
<div class="container">
    <h1>{{ $student->user->first_name }} {{ $student->user->last_name }}</h1>
    <dl class="row">
        <dt class="col-sm-3">Email</dt>
        <dd class="col-sm-9">{{ $student->user->email }}</dd>
        <dt class="col-sm-3">Student number</dt>
        <dd class="col-sm-9">{{ $student->student_number }}</dd>
        <dt class="col-sm-3">Course</dt>
        <dd class="col-sm-9">{{ $student->course->name }}</dd>
        <dt class="col-sm-3">Faculty</dt>
        <dd class="col-sm-9">{{ $student->course->faculty->name }}</dd>
        <dt class="col-sm-3">Status</dt>
        <dd class="col-sm-9">{{ $student->user->status->label() }}</dd>
    </dl>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-secondary">Edit</a>
        <a href="{{ route('admin.students.id-card', $student) }}" class="btn btn-primary">Download ID Card</a>
        <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
@endsection
