@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Assign Teacher to Subject</h1>
    
    <form method="POST" action="{{ route('admin.teacher-subjects.store') }}">
        @csrf
        <div class="mb-3">
            <label for="teacher_id" class="form-label">Teacher</label>
            <select id="teacher_id" name="teacher_id" class="form-control" required>
                <option value="">-- Select Teacher --</option>
                @foreach ($teachers as $teacher)
                    <option value="{{ $teacher->id }}">{{ $teacher->user->first_name }} {{ $teacher->user->last_name }}</option>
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
        <button type="submit" class="btn btn-primary">Assign</button>
        <a href="{{ route('admin.teacher-subjects.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection
