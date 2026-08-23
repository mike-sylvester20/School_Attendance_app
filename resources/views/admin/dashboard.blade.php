@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="container">
    <div class="mb-4"><p class="text-uppercase text-muted small mb-1">Administration</p><h1 class="mb-1">Institution Overview</h1><p class="text-muted mb-0">A current view of people, subjects, sessions, and attendance.</p></div>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3"><a href="{{ route('admin.students.index') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body"><div class="text-muted small">Total students</div><div class="fs-2">{{ $stats['students'] }}</div><span class="text-primary small">View student records</span></div></a></div>
        <div class="col-sm-6 col-xl-3"><a href="{{ route('admin.teachers.index') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body"><div class="text-muted small">Total teachers</div><div class="fs-2">{{ $stats['teachers'] }}</div><span class="text-primary small">View teacher records</span></div></a></div>
        <div class="col-sm-6 col-xl-3"><a href="{{ route('admin.subjects.index') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body"><div class="text-muted small">Total subjects</div><div class="fs-2">{{ $stats['subjects'] }}</div><span class="text-primary small">View subject records</span></div></a></div>
        <div class="col-sm-6 col-xl-3"><a href="{{ route('admin.attendance.index') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body"><div class="text-muted small">Active sessions</div><div class="fs-2">{{ $stats['activeSessions'] }}</div><span class="text-primary small">View attendance overview</span></div></a></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5"><a href="{{ route('admin.attendance.index') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body"><h2 class="h5">Overall attendance</h2><div class="display-5">{{ $stats['attendancePercentage'] }}%</div><p class="text-muted mb-0">{{ $stats['attendancePresent'] }} present records out of {{ $stats['attendanceTotal'] }} total attendance records.</p></div></a></div>
        <div class="col-lg-7"><section class="card h-100"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Quick tools</h2><a href="{{ route('notifications.index') }}" class="text-primary small">Notifications @if ($unreadNotificationCount > 0)({{ $unreadNotificationCount }} unread)@endif</a></div><div class="d-flex flex-wrap gap-2 mb-4"><a href="{{ route('admin.students.create') }}" class="btn btn-primary">Add Student</a><a href="{{ route('admin.teachers.create') }}" class="btn btn-primary">Add Teacher</a><a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary">Manage Teachers</a></div><form method="GET" action="{{ route('admin.dashboard') }}"><label for="teacher-search" class="form-label">Search for Teacher</label><div class="input-group"><input id="teacher-search" name="teacher_search" value="{{ $teacherSearch }}" class="form-control" placeholder="Name or email"><button class="btn btn-outline-primary" type="submit">Search</button></div></form>@if ($teacherSearch !== '')<div class="list-group list-group-flush mt-3">@forelse ($teachers as $teacher)<a href="{{ route('admin.teachers.show', $teacher) }}" class="list-group-item list-group-item-action px-0">{{ $teacher->user->first_name }} {{ $teacher->user->last_name }} <span class="text-muted">{{ $teacher->user->email }}</span></a>@empty<li class="list-group-item px-0 text-muted">No matching teachers found.</li>@endforelse</div>@endif</div></section></div>
    </div>
</div>
@endsection
