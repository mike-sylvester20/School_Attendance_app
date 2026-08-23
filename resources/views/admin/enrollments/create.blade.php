@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Enroll Student in Subject</h1>
    
    <form method="POST" action="{{ route('admin.enrollments.store') }}">
        @csrf
        <div class="mb-3">
            <label for="student_id" class="form-label">Student</label>
            <select id="student_id" name="student_id" class="form-control" required>
                <option value="">-- Select Student --</option>
                @foreach ($students as $student)
                    <option value="{{ $student->id }}">{{ $student->user->first_name }} {{ $student->user->last_name }} ({{ $student->course->name }})</option>
                @endforeach
            </select>
        </div>
        <fieldset class="mb-3">
            <legend class="form-label">Subjects</legend>
            @foreach ($subjects as $subject)
                <div class="form-check">
                    <input id="subject_{{ $subject->id }}" type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" class="form-check-input" @checked(in_array($subject->id, old('subject_ids', [])))>
                    <label for="subject_{{ $subject->id }}" class="form-check-label">{{ $subject->name }} ({{ $subject->course->name }})</label>
                </div>
            @endforeach
            @error('subject_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </fieldset>
        <button type="submit" class="btn btn-primary">Enroll</button>
        <a href="{{ route('admin.enrollments.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection
