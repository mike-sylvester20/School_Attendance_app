@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h1>Session Details</h1>
        </div>
    </div>

    <div class="teacher-session-detail-grid">
    <div class="card teacher-session-detail-card">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Subject</dt>
                <dd class="col-sm-9">{{ $lectureSession->subject->name }}</dd>

                <dt class="col-sm-3">Course</dt>
                <dd class="col-sm-9">{{ $lectureSession->subject->course->name }}</dd>

                <dt class="col-sm-3">Venue</dt>
                <dd class="col-sm-9">{{ $lectureSession->venue }}</dd>

                <dt class="col-sm-3">Scheduled</dt>
                <dd class="col-sm-9">{{ $lectureSession->scheduled_at?->format('Y-m-d H:i') }}</dd>

                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9">
                    <span class="badge bg-secondary">{{ $lectureSession->session_status->label() }}</span>
                </dd>
                <dt class="col-sm-3">Confirmation</dt>
                <dd class="col-sm-9">{{ $lectureSession->verification_status === App\Enums\VerificationStatus::Verified ? 'Confirmed' : 'Awaiting confirmation' }}</dd>

                @if ($lectureSession->scanning_started_at)
                    <dt class="col-sm-3">Scanning Started</dt>
                    <dd class="col-sm-9">{{ $lectureSession->scanning_started_at->format('Y-m-d H:i') }}</dd>
                @endif

                @if ($lectureSession->scanning_ended_at)
                    <dt class="col-sm-3">Scanning Ended</dt>
                    <dd class="col-sm-9">{{ $lectureSession->scanning_ended_at->format('Y-m-d H:i') }}</dd>
                @endif
            </dl>
        </div>
    </div>

    @php
        $status = $lectureSession->session_status;
    @endphp

    <details class="card teacher-session-detail-card">
        <summary class="card-header">Session controls</summary>
        <div class="card-body">
    @if ($status === App\Enums\SessionStatus::Scheduled)
        <div class="d-flex gap-2">
            @if ($lectureSession->verification_status === App\Enums\VerificationStatus::Pending && $lectureSession->confirmation_mode === App\Enums\ConfirmationMode::Deferred)
                <form method="POST" action="{{ route('teacher.sessions.confirm', $lectureSession) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success">Confirm</button>
                </form>
            @endif
            <form method="POST" action="{{ route('teacher.sessions.start-scanning', $lectureSession) }}">
                @csrf
                <button type="submit" class="btn btn-primary">Start Scanning</button>
            </form>
            <form method="POST" action="{{ route('teacher.sessions.cancel', $lectureSession) }}" data-confirmation-title="Cancel session" data-confirmation-message="Cancel this scheduled session?">
                @csrf
                <button type="submit" class="btn btn-outline-danger">Cancel</button>
            </form>
        </div>
    @elseif ($status === App\Enums\SessionStatus::ScanningActive)
        <div>
            <form method="POST" action="{{ route('teacher.sessions.complete', $lectureSession) }}" data-confirmation-title="Complete session" data-confirmation-message="Complete this session and generate absences?">
                @csrf
                <button type="submit" class="btn btn-success">Complete</button>
            </form>
        </div>

        <section class="card mt-4" data-attendance-scanner
            data-attendance-endpoint="{{ route('teacher.sessions.attendance.store', $lectureSession) }}">
            <div class="card-header">Attendance Scanner</div>
            <div class="card-body">
                <div data-scanner-mobile-block hidden>
                    <p class="mb-0">Attendance scanning is only supported on the class computer. Please use a desktop browser.</p>
                </div>
                <div data-scanner-desktop-content>
                <p class="text-muted">Scan attendance for {{ $lectureSession->subject->name }}.</p>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="ratio ratio-4x3 bg-dark rounded overflow-hidden">
                            <video data-scanner-video autoplay muted playsinline aria-label="Camera preview"></video>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <label class="form-label" for="scanner-camera">Camera</label>
                        <div class="input-group">
                            <select class="form-select" id="scanner-camera" data-scanner-camera disabled>
                                <option value="">Choose a camera</option>
                            </select>
                            <button type="button" class="btn btn-outline-secondary" data-scanner-refresh title="Refresh cameras" aria-label="Refresh cameras">Refresh</button>
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-primary" data-scanner-start disabled>Start scanner</button>
                            <button type="button" class="btn btn-outline-secondary" data-scanner-stop disabled>Stop scanner</button>
                        </div>

                        <p class="mt-3 mb-1" data-scanner-state role="status">Preparing camera access...</p>
                        <div class="alert d-none mt-3 mb-0" data-scanner-feedback role="alert"></div>

                        <form method="POST" action="{{ route('teacher.sessions.attendance.store', $lectureSession) }}" class="mt-4">
                            @csrf
                            <label class="form-label" for="manual-qr-payload">Enter QR token manually</label>
                            <div class="input-group">
                                <input id="manual-qr-payload" name="qr_payload" class="form-control" maxlength="16" required>
                                <button type="submit" class="btn btn-outline-primary">Record attendance</button>
                            </div>
                            <div class="form-text">Use the 16-character token printed on the student ID card.</div>
                        </form>
                    </div>
                </div>
                </div>
            </div>
        </section>
    @endif
        </div>
    </details>

    <div class="teacher-session-detail-card teacher-session-detail-report">
        <a href="{{ route('teacher.sessions.attendance-report', $lectureSession) }}" class="btn btn-outline-primary">View Attendance Report</a>
    </div>
    </div>
</div>
@endsection
