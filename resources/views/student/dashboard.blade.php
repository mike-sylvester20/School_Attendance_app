@extends('layouts.app')

@section('title', 'Student Dashboard')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Student Dashboard</p>
            <h1 class="mb-1">Welcome, {{ $student->user->first_name }}</h1>
            <p class="text-muted mb-0">A quick view of your academic journey.</p>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6"><section class="card h-100"><div class="card-body"><p class="text-muted small mb-1">Faculty</p><h2 class="h5 mb-0">{{ $student->course?->faculty?->name ?? 'Not assigned' }}</h2></div></section></div>
        <div class="col-md-6"><section class="card h-100"><div class="card-body"><p class="text-muted small mb-1">Course</p><h2 class="h5 mb-0">{{ $student->course?->name ?? 'Not assigned' }}</h2></div></section></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5"><section class="card h-100"><div class="card-body"><h2 class="h5">Attendance overview</h2><div class="ratio ratio-1x1"><canvas id="attendance-chart" aria-label="Attendance overview chart" data-attendance-chart="{{ json_encode($attendanceSummary) }}"></canvas></div><div class="row text-center mt-3"><div class="col"><strong>{{ $attendanceSummary['attended'] }}</strong><small class="d-block text-muted">Attended</small></div><div class="col"><strong>{{ $attendanceSummary['total'] }}</strong><small class="d-block text-muted">Total sessions</small></div><div class="col"><strong>{{ $attendanceSummary['percentage'] }}%</strong><small class="d-block text-muted">Overall</small></div></div></div></section></div>
        <div class="col-lg-7">
            @if ($recentAttendance->isNotEmpty())
                <a href="{{ route('student.attendance') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Recent attended sessions</h2><span class="text-primary small">View history</span></div><div class="list-group list-group-flush">@foreach ($recentAttendance as $attendanceLog)<div class="list-group-item px-0"><strong>{{ $attendanceLog->lectureSession?->subject?->name ?? 'Unknown subject' }}</strong><span class="d-block text-muted small">{{ $attendanceLog->lectureSession?->scheduled_at?->format('Y-m-d H:i') ?? 'Unknown time' }}</span></div>@endforeach</div></div></a>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const attendanceChart = document.getElementById('attendance-chart');
        const attendanceData = JSON.parse(attendanceChart.dataset.attendanceChart);
        new Chart(attendanceChart, { type: 'doughnut', data: { labels: ['Attended', 'Remaining'], datasets: [{ data: [attendanceData.attended, Math.max(attendanceData.total - attendanceData.attended, 0)], backgroundColor: ['#2c6bed', '#e6eaf0'], borderWidth: 0 }] }, options: { cutout: '72%', plugins: { legend: { position: 'bottom' } } } });
    </script>
</div>
@endsection
