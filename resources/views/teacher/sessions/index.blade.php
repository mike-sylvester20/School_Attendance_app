@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <h1 class="mb-0">My Sessions</h1>
            @if ($subjects->isNotEmpty())
                <div class="dropdown"><button class="btn btn-primary" type="button" data-bs-toggle="dropdown" aria-expanded="false">New Session</button><ul class="dropdown-menu dropdown-menu-end"><li><h2 class="dropdown-header">Choose a subject</h2></li>@foreach ($subjects as $subject)<li><a class="dropdown-item" href="{{ route('teacher.subjects.sessions.create', $subject) }}">{{ $subject->name }}</a></li>@endforeach</ul></div>
            @endif
        </div>
    </div>

    <div class="teacher-session-panels">
        <section class="teacher-session-section">
            <div class="teacher-session-section__header">
                <h2>Needs Confirmation</h2>
                <span class="badge bg-warning text-dark">{{ $needsConfirmation->count() }}</span>
            </div>
            <div class="teacher-session-section__list">
                @if ($needsConfirmation->isNotEmpty())
                    <div class="table-responsive mb-0">
                        <table class="table table-sm align-middle mb-0 teacher-session-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Date and time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($needsConfirmation as $session)
                                    <tr class="{{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'teacher-session-row--ongoing' : '' }}">
                                        <td>{{ $session->subject->name }}</td>
                                        <td>{{ $session->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                        <td><span class="badge {{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'Ongoing' : $session->session_status->label() }}</span></td>
                                        <td class="d-flex gap-2 flex-wrap">
                                            <a href="{{ route('teacher.sessions.show', $session) }}" class="btn btn-sm btn-outline-primary">View</a>
                                            <form method="POST" action="{{ route('teacher.sessions.confirm', $session) }}" data-confirmation-title="Confirm session" data-confirmation-message="Confirm this scheduled session?">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success">Confirm</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="teacher-session-section__empty mb-0">No sessions need confirmation.</p>
                @endif
            </div>
        </section>

        <section class="teacher-session-section">
            <div class="teacher-session-section__header">
                <h2>Upcoming (Confirmed)</h2>
                <span class="badge bg-success">{{ $upcomingConfirmed->count() }}</span>
            </div>
            <div class="teacher-session-section__list">
                @if ($upcomingConfirmed->isNotEmpty())
                    <div class="table-responsive mb-0">
                        <table class="table table-sm align-middle mb-0 teacher-session-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Date and time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($upcomingConfirmed as $session)
                                    <tr class="{{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'teacher-session-row--ongoing' : '' }}">
                                        <td>{{ $session->subject->name }}</td>
                                        <td>{{ $session->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                        <td><span class="badge {{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'bg-danger' : 'bg-success' }}">{{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'Ongoing' : $session->session_status->label() }}</span></td>
                                        <td><a href="{{ route('teacher.sessions.show', $session) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="teacher-session-section__empty mb-0">No confirmed upcoming sessions.</p>
                @endif
            </div>
        </section>

        <section class="teacher-session-section">
            <div class="teacher-session-section__header">
                <h2>Completed</h2>
                <span class="badge bg-secondary">{{ $completed->count() }}</span>
            </div>
            <div class="teacher-session-section__list">
                @if ($completed->isNotEmpty())
                    <div class="table-responsive mb-0">
                        <table class="table table-sm align-middle mb-0 teacher-session-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Date and time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($completed as $session)
                                    <tr class="{{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'teacher-session-row--ongoing' : '' }}">
                                        <td>{{ $session->subject->name }}</td>
                                        <td>{{ $session->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                        <td>
                                            @php
                                                $sessionBadge = $session->session_status === App\Enums\SessionStatus::Cancelled
                                                    ? 'bg-danger'
                                                    : 'bg-secondary';
                                            @endphp
                                            <span class="badge {{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'bg-danger' : $sessionBadge }}">{{ $session->session_status === App\Enums\SessionStatus::ScanningActive ? 'Ongoing' : $session->session_status->label() }}</span>
                                        </td>
                                        <td><a href="{{ route('teacher.sessions.show', $session) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="teacher-session-section__empty mb-0">No completed sessions.</p>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
