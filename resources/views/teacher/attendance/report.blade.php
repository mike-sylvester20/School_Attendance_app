@extends('layouts.app')

@section('title', 'Session Attendance')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Teacher Portal</p>
            <h1 class="mb-1">Session Attendance</h1>
            <p class="text-muted mb-0">Read-only attendance for this lecture session.</p>
        </div>
    </div>

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Session Information</h2>
            <dl class="row mb-0">
                <dt class="col-sm-3">Subject</dt>
                <dd class="col-sm-9">{{ $lectureSession->subject?->name ?? 'Unknown subject' }}</dd>

                <dt class="col-sm-3">Subject code</dt>
                <dd class="col-sm-9">{{ $lectureSession->subject?->code ?? '—' }}</dd>

                <dt class="col-sm-3">Course</dt>
                <dd class="col-sm-9">{{ $lectureSession->subject?->course?->name ?? '—' }}</dd>

                <dt class="col-sm-3">Date and time</dt>
                <dd class="col-sm-9">{{ $lectureSession->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</dd>

                <dt class="col-sm-3">Venue</dt>
                <dd class="col-sm-9">{{ $lectureSession->venue }}</dd>
            </dl>
        </div>
    </section>

    <div class="row g-3 mb-4" aria-label="Attendance summary">
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted small">Present</div><div class="fs-3">{{ $counts['present'] }}</div></div></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted small">Absent</div><div class="fs-3">{{ $counts['absent'] }}</div></div></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted small">Excused</div><div class="fs-3">{{ $counts['excused'] }}</div></div></div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted small">Total</div><div class="fs-3">{{ $counts['total'] }}</div></div></div>
        </div>
    </div>

    <section class="card">
        <div class="card-body">
            <h2 class="h5">Attendance Records</h2>
            <form method="GET" class="row g-2 mb-4">
                <div class="col-md-6"><label class="form-label" for="attendance-search">Student search</label><input id="attendance-search" name="search" value="{{ $filters['search'] }}" class="form-control" placeholder="Name or student number"></div>
                <div class="col-md-4"><label class="form-label" for="attendance-status">Status</label><select id="attendance-status" name="status" class="form-select"><option value="">All statuses</option>@foreach (\App\Enums\AttendanceStatus::cases() as $status)<option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
                <div class="col-md-2 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100">Filter</button></div>
            </form>

            @if ($attendanceLogs->isEmpty())
                <p class="text-muted mb-0">No attendance records have been recorded for this session.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Student name</th>
                                <th scope="col">Student number</th>
                                <th scope="col">Status</th>
                                <th scope="col">Scanned time</th>
                                <th scope="col">Correction</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attendanceLogs as $attendanceLog)
                                <tr>
                                    <td>{{ $attendanceLog->student?->user?->first_name }} {{ $attendanceLog->student?->user?->last_name }}</td>
                                    <td>{{ $attendanceLog->student?->student_number ?? '—' }}</td>
                                    <td><span class="badge status-badge status-badge--{{ $attendanceLog->status->value }}">{{ $attendanceLog->status->label() }}</span></td>
                                    <td>{{ $attendanceLog->scanned_at?->format('Y-m-d H:i') ?? 'Not scanned' }}</td>
                                    <td>
                                        @if ($lectureSession->session_status === \App\Enums\SessionStatus::Completed)
                                            <form method="POST" action="{{ route('teacher.attendance.correct', $attendanceLog) }}" class="correction-form">
                                                @csrf
                                                <label class="visually-hidden" for="correction-status-{{ $attendanceLog->id }}">New status</label>
                                                <select id="correction-status-{{ $attendanceLog->id }}" name="new_status" class="form-select form-select-sm mb-1" required>
                                                    @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <label class="visually-hidden" for="correction-reason-{{ $attendanceLog->id }}">Correction reason</label>
                                                <input id="correction-reason-{{ $attendanceLog->id }}" type="text" name="reason" class="form-control form-control-sm mb-1" placeholder="Reason">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                            </form>
                                        @else
                                            <span class="text-muted">Available after completion</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <div class="mt-4">
        <a href="{{ route('teacher.sessions.show', $lectureSession) }}" class="btn btn-secondary">Back to Session</a>
    </div>
</div>
@endsection
