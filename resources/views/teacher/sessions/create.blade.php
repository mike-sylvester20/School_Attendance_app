@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h1>Create Lecture Session</h1>
            <p class="text-muted">Subject: {{ $subject->name }} ({{ $subject->code }})</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('teacher.subjects.sessions.store', $subject) }}">
                @csrf

                <p class="form-text mb-4">Choose where and when this lecture takes place. You can start attendance scanning from the session page.</p>

                <div class="mb-3">
                    <label for="venue" class="form-label">Venue</label>
                    <input id="venue" name="venue" type="text" class="form-control @error('venue') is-invalid @enderror" value="{{ old('venue') }}" required autocomplete="off" aria-describedby="venue-help">
                    <div id="venue-help" class="form-text">Use a room, hall, or online meeting location.</div>
                    @error('venue')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <fieldset class="mb-4">
                    <legend class="form-label">Session confirmation</legend>
                    <div class="form-check"><input id="confirmation_mode_immediate" name="confirmation_mode" type="radio" value="immediate" class="form-check-input" @checked(old('confirmation_mode') === 'immediate') required><label for="confirmation_mode_immediate" class="form-check-label">Confirm now — guaranteed to happen</label></div>
                    <div class="form-check"><input id="confirmation_mode_deferred" name="confirmation_mode" type="radio" value="deferred" class="form-check-input" @checked(old('confirmation_mode') === 'deferred')><label for="confirmation_mode_deferred" class="form-check-label">Confirm later — I’ll confirm closer to the date.</label></div>
                    @error('confirmation_mode')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </fieldset>

                <div class="mb-3">
                    <label for="scheduled_at" class="form-label">Scheduled date and time</label>
                    <input id="scheduled_at" name="scheduled_at" type="datetime-local" class="form-control @error('scheduled_at') is-invalid @enderror" value="{{ old('scheduled_at') }}" required aria-describedby="scheduled-at-help">
                    <div id="scheduled-at-help" class="form-text">Select the lecture date and start time. It cannot be in the past.</div>
                    @error('scheduled_at')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('teacher.subjects') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
