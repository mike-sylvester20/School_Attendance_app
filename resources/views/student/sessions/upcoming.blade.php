@extends('layouts.app')

@section('title', 'Upcoming Sessions')

@section('content')
<div class="container">
    <div class="mb-4"><p class="text-uppercase text-muted small mb-1">Student Portal</p><h1 class="mb-1">Upcoming Sessions</h1><p class="text-muted mb-0">Future sessions for your enrolled subjects.</p></div>

    @if ($sessions->isEmpty())
        <section class="card"><div class="card-body"><p class="text-muted mb-0">No upcoming sessions are available.</p></div></section>
    @else
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Subject</th><th>Course</th><th>Scheduled</th><th>Venue</th><th>Confirmation</th></tr></thead><tbody>
            @foreach ($sessions as $session)
                <tr><td>{{ $session->subject->name }}</td><td>{{ $session->subject->course->name }}</td><td>{{ $session->scheduled_at?->format('Y-m-d H:i') }}</td><td>{{ $session->venue }}</td><td><span class="badge {{ $session->verification_status === App\Enums\VerificationStatus::Verified ? 'bg-success' : 'bg-warning text-dark' }}">{{ $session->verification_status === App\Enums\VerificationStatus::Verified ? 'Confirmed' : 'Awaiting confirmation' }}</span></td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div>
@endsection