@extends('layouts.app')

@section('title', 'Attendance Overview')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Admin Portal</p>
            <h1 class="mb-1">Attendance Overview</h1>
            <p class="text-muted mb-0">Read-only attendance records across the system.</p>
        </div>
    </div>

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Filters</h2>
            <form method="GET" action="{{ route('admin.attendance.index') }}">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-2">
                        <label class="form-label" for="attendance-from">From</label>
                        <input id="attendance-from" name="from" type="date" class="form-control @error('from') is-invalid @enderror" value="{{ $filters['from'] ?? '' }}">
                        @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 col-lg-2">
                        <label class="form-label" for="attendance-to">To</label>
                        <input id="attendance-to" name="to" type="date" class="form-control @error('to') is-invalid @enderror" value="{{ $filters['to'] ?? '' }}">
                        @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label" for="attendance-faculty">Faculty</label>
                        <select id="attendance-faculty" name="faculty_id" class="form-select @error('faculty_id') is-invalid @enderror">
                            <option value="">All faculties</option>
                            @foreach ($faculties as $faculty)
                                <option value="{{ $faculty->id }}" @selected((string) ($filters['faculty_id'] ?? '') === (string) $faculty->id)>{{ $faculty->name }}</option>
                            @endforeach
                        </select>
                        @error('faculty_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label" for="attendance-course">Course</label>
                        <select id="attendance-course" name="course_id" class="form-select @error('course_id') is-invalid @enderror">
                            <option value="">All courses</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((string) ($filters['course_id'] ?? '') === (string) $course->id)>{{ $course->name }}</option>
                            @endforeach
                        </select>
                        @error('course_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label" for="attendance-subject">Subject</label>
                        <select id="attendance-subject" name="subject_id" class="form-select @error('subject_id') is-invalid @enderror">
                            <option value="">All subjects</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected((string) ($filters['subject_id'] ?? '') === (string) $subject->id)>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                        @error('subject_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex gap-2 align-items-end">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="{{ route('admin.attendance.index') }}" class="btn btn-outline-secondary">Clear</a>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <div class="row g-3 mb-4" aria-label="Attendance summary">
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Present</div><div class="fs-3">{{ $counts['present'] }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Absent</div><div class="fs-3">{{ $counts['absent'] }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Excused</div><div class="fs-3">{{ $counts['excused'] }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Total</div><div class="fs-3">{{ $counts['total'] }}</div></div></div></div>
    </div>

    <section class="card">
        <div class="card-body">
            <h2 class="h5">Attendance Records</h2>

            @if ($attendanceLogs->isEmpty())
                <p class="text-muted mb-0">{{ count($filters) > 0 ? 'No attendance records match the selected filters.' : 'No attendance records are available.' }}</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Student</th>
                                <th scope="col">Student Number</th>
                                <th scope="col">Subject</th>
                                <th scope="col">Code</th>
                                <th scope="col">Course</th>
                                <th scope="col">Faculty</th>
                                <th scope="col">Teacher</th>
                                <th scope="col">Session Date/Time</th>
                                <th scope="col">Status</th>
                                <th scope="col">Scanned Time</th>
                                <th scope="col">Correction</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attendanceLogs as $attendanceLog)
                                <tr>
                                    <td>{{ $attendanceLog->student?->user?->first_name }} {{ $attendanceLog->student?->user?->last_name }}</td>
                                    <td>{{ $attendanceLog->student?->student_number ?? '—' }}</td>
                                    <td>{{ $attendanceLog->lectureSession?->subject?->name ?? 'Unknown subject' }}</td>
                                    <td>{{ $attendanceLog->lectureSession?->subject?->code ?? '—' }}</td>
                                    <td>{{ $attendanceLog->lectureSession?->subject?->course?->name ?? '—' }}</td>
                                    <td>{{ $attendanceLog->lectureSession?->subject?->course?->faculty?->name ?? '—' }}</td>
                                    <td>{{ $attendanceLog->lectureSession?->teacher?->user?->first_name }} {{ $attendanceLog->lectureSession?->teacher?->user?->last_name }}</td>
                                    <td>{{ $attendanceLog->lectureSession?->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td>{{ $attendanceLog->status->label() }}</td>
                                    <td>{{ $attendanceLog->scanned_at?->format('Y-m-d H:i') ?? 'Not scanned' }}</td>
                                    <td>
                                        @if ($attendanceLog->lectureSession?->session_status === \App\Enums\SessionStatus::Completed)
                                            <form method="POST" action="{{ route('admin.attendance.correct', $attendanceLog) }}">
                                                @csrf
                                                <select name="new_status" class="form-select form-select-sm mb-1" required>
                                                    @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="reason" class="form-control form-control-sm mb-1" placeholder="Reason">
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

            @if ($attendanceLogs->hasPages())
                <div class="mt-4">
                    {{ $attendanceLogs->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
