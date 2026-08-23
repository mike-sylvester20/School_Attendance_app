<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Attendance System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $role = $user?->role->value;
    $dashboardRoute = match ($role) {
        'admin' => 'admin.dashboard',
        'teacher' => 'teacher.dashboard',
        'student' => 'student.dashboard',
        default => 'dashboard',
    };
    $initials = collect([$user?->first_name, $user?->last_name])->filter()->map(fn ($name) => strtoupper(substr($name, 0, 1)))->implode('');
    $unreadNotificationCount = $user?->receivedNotifications()->where('is_read', false)->count() ?? 0;
@endphp
<body>
    <a class="app-skip-link" href="#main-content">Skip to main content</a>
    <div class="app-shell">
        <aside class="app-sidebar" data-app-sidebar>
            <div class="app-sidebar__brand"><a href="{{ route($dashboardRoute) }}">Attendance<span>Hub</span></a><button type="button" class="app-icon-button d-lg-none" data-sidebar-close aria-label="Close navigation">&times;</button></div>
            <nav class="app-sidebar__nav" aria-label="Primary navigation">
                <p class="app-nav-label">Workspace</p>
                @if ($role === 'admin')
                    <a class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">Dashboard</a><a class="{{ request()->routeIs('admin.attendance.*') ? 'is-active' : '' }}" href="{{ route('admin.attendance.index') }}">Attendance Overview</a>
                    <p class="app-nav-label">Academic</p><a class="{{ request()->routeIs('admin.faculties.*') ? 'is-active' : '' }}" href="{{ route('admin.faculties.index') }}">Faculties</a><a class="{{ request()->routeIs('admin.courses.*') ? 'is-active' : '' }}" href="{{ route('admin.courses.index') }}">Courses</a><a class="{{ request()->routeIs('admin.subjects.*') ? 'is-active' : '' }}" href="{{ route('admin.subjects.index') }}">Subjects</a><a class="{{ request()->routeIs('admin.students.*') ? 'is-active' : '' }}" href="{{ route('admin.students.index') }}">Students</a><a class="{{ request()->routeIs('admin.teachers.*') ? 'is-active' : '' }}" href="{{ route('admin.teachers.index') }}">Teachers</a><a class="{{ request()->routeIs('admin.teacher-subjects.*') ? 'is-active' : '' }}" href="{{ route('admin.teacher-subjects.index') }}">Teacher Assignments</a><a class="{{ request()->routeIs('admin.enrollments.*') ? 'is-active' : '' }}" href="{{ route('admin.enrollments.index') }}">Student Enrollments</a>
                @elseif ($role === 'teacher')
                    <a class="{{ request()->routeIs('teacher.dashboard') ? 'is-active' : '' }}" href="{{ route('teacher.dashboard') }}">Dashboard</a><a class="{{ request()->routeIs('teacher.subjects') ? 'is-active' : '' }}" href="{{ route('teacher.subjects') }}">My Subjects</a><a class="{{ request()->routeIs('teacher.sessions.*') ? 'is-active' : '' }}" href="{{ route('teacher.sessions.index') }}">My Sessions</a>
                @elseif ($role === 'student')
                    <a class="{{ request()->routeIs('student.dashboard') ? 'is-active' : '' }}" href="{{ route('student.dashboard') }}">Dashboard</a><a class="{{ request()->routeIs('student.sessions.*') ? 'is-active' : '' }}" href="{{ route('student.sessions.upcoming') }}">Upcoming Sessions</a><a class="{{ request()->routeIs('student.profile') ? 'is-active' : '' }}" href="{{ route('student.profile') }}">Profile &amp; Academic Information</a><a class="{{ request()->routeIs('student.attendance') ? 'is-active' : '' }}" href="{{ route('student.attendance') }}">Attendance History</a>
                @endif
                <p class="app-nav-label">Communication</p><a class="{{ request()->routeIs('announcements.*') ? 'is-active' : '' }}" href="{{ route('announcements.index') }}">Announcements</a><a class="{{ request()->routeIs('notifications.*') ? 'is-active' : '' }}" href="{{ route('notifications.index') }}">Notifications @if ($unreadNotificationCount > 0)<span class="app-nav-count">{{ $unreadNotificationCount }}</span>@endif</a>
            </nav>
        </aside>
        <div class="app-shell__scrim d-lg-none" data-sidebar-scrim></div>
        <div class="app-shell__body">
            <header class="app-header"><button type="button" class="app-icon-button" data-sidebar-toggle aria-expanded="false" aria-label="Open navigation"><span></span><span></span><span></span></button><div class="dropdown"><button class="app-avatar" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Open profile menu">{{ $initials ?: '?' }}</button><div class="dropdown-menu dropdown-menu-end app-profile-menu"><div class="app-profile-menu__identity"><strong>{{ $user?->first_name }} {{ $user?->last_name }}</strong><span>{{ ucfirst($role ?? 'user') }}</span>@if ($role === 'teacher')<small>{{ $user->teacher?->faculty?->name }}</small>@endif @if ($role === 'student')<small>{{ $user->student?->course?->name }}</small>@endif</div><div class="dropdown-divider"></div><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="dropdown-item">Log out</button></form></div></div></header>
            <main id="main-content" class="app-main" tabindex="-1">
                <x-flash-messages />
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <x-confirmation-modal />
    @stack('scripts')
</body>
</html>
