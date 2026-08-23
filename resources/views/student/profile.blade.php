@extends('layouts.app')

@section('title', 'Profile & Academic Information')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Student Portal</p>
            <h1 class="mb-1">Profile &amp; Academic Information</h1>
            <p class="text-muted mb-0">Your read-only student information.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Personal Information</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Full name</dt>
                        <dd class="col-sm-7">{{ $student->user->first_name }} {{ $student->user->last_name }}</dd>

                        <dt class="col-sm-5">Email</dt>
                        <dd class="col-sm-7">{{ $student->user->email }}</dd>

                        <dt class="col-sm-5">Student number</dt>
                        <dd class="col-sm-7">{{ $student->student_number }}</dd>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Academic Information</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Course</dt>
                        <dd class="col-sm-7">{{ $student->course?->name ?? 'Not assigned' }}</dd>

                        <dt class="col-sm-5">Faculty</dt>
                        <dd class="col-sm-7">{{ $student->course?->faculty?->name ?? 'Not assigned' }}</dd>
                    </dl>
                    <hr>
                    <h3 class="h6">Attendance analysis</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-7">Total sessions</dt><dd class="col-sm-5">{{ $attendanceSummary['total'] }}</dd>
                        <dt class="col-sm-7">Present</dt><dd class="col-sm-5">{{ $attendanceSummary['present'] }}</dd>
                        <dt class="col-sm-7">Absent</dt><dd class="col-sm-5">{{ $attendanceSummary['absent'] }}</dd>
                        <dt class="col-sm-7">Excused</dt><dd class="col-sm-5">{{ $attendanceSummary['excused'] }}</dd>
                        <dt class="col-sm-7">Overall attendance</dt><dd class="col-sm-5">{{ $attendanceSummary['percentage'] }}%</dd>
                    </dl>
                    @if ($subjectAttendance->isNotEmpty())
                        <h3 class="h6 mt-4">By subject</h3>
                        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th scope="col">Subject</th><th scope="col">Attendance</th></tr></thead><tbody>@foreach ($subjectAttendance as $subjectName => $subjectSummary)<tr><td>{{ $subjectName }}</td><td>{{ $subjectSummary['present'] }}/{{ $subjectSummary['total'] }} ({{ $subjectSummary['percentage'] }}%)</td></tr>@endforeach</tbody></table></div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-12">
            <section class="card">
                <div class="card-body">
                    <h2 class="h5">Enrolled Subjects</h2>

                    @if ($student->subjects->isEmpty())
                        <p class="text-muted mb-0">No subjects are currently enrolled.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Subject</th>
                                        <th scope="col">Code</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($student->subjects as $subject)
                                        <tr>
                                            <td>{{ $subject->name }}</td>
                                            <td>{{ $subject->code }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

</div>
@endsection
