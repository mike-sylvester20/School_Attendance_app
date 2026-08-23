@extends('layouts.app')

@section('title', 'Attendance History')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Student Portal</p>
            <h1 class="mb-1">Attendance History</h1>
            <p class="text-muted mb-0">Your recorded attendance, newest sessions first.</p>
        </div>
    </div>

    <section class="card">
        <div class="card-body">
            @if ($attendanceLogs->isEmpty())
                <p class="text-muted mb-0">No attendance records are available yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Subject</th>
                                <th scope="col">Status</th>
                                <th scope="col">Scanned time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attendanceLogs as $attendanceLog)
                                <tr>
                                    <td>
                                        <div>{{ $attendanceLog->lectureSession?->subject?->name ?? 'Unknown subject' }}</div>
                                        <small class="text-muted">{{ $attendanceLog->lectureSession?->subject?->code ?? '—' }}</small>
                                    </td>
                                    <td>{{ $attendanceLog->status->label() }}</td>
                                    <td>{{ $attendanceLog->scanned_at?->format('Y-m-d H:i') ?? 'Not scanned' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

</div>
@endsection
