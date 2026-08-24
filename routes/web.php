<?php

use App\Http\Controllers\Admin\AdminAttendanceController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\FacultyController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\SubjectEnrollmentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeacherSubjectController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Student\StudentAttendanceController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentProfileController;
use App\Http\Controllers\Student\StudentSessionController;
use App\Http\Controllers\Teacher\LectureSessionController;
use App\Http\Controllers\Teacher\TeacherAttendanceReportController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use App\Http\Controllers\Teacher\TeacherSessionController;
use App\Models\SubjectEnrollment;
use App\Models\TeacherSubject;
use App\Models\AttendanceLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/debug-jobs-xk92', function () {
    return response()->json([
        'pending_jobs' => DB::table('jobs')->count(),
        'pending_jobs_detail' => DB::table('jobs')->get(),
        'failed_jobs' => DB::table('failed_jobs')->count(),
        'failed_jobs_detail' => DB::table('failed_jobs')
            ->orderBy('failed_at', 'desc')
            ->take(5)
            ->get(['id', 'connection', 'queue', 'exception', 'failed_at']),
    ]);
});

Route::get('/debug-logs-xk92', function () {
    $logPath = storage_path('logs/laravel.log');
    if (! file_exists($logPath)) {
        return response('LOG FILE NOT FOUND', 404)->header('Content-Type', 'text/plain');
    }

    $lines = file($logPath);
    $tail = array_slice($lines, -150);

    return response(implode('', $tail), 200)->header('Content-Type', 'text/plain');
});

Route::get('/debug-mail-config-xk92', function () {
    return response()->json([
        'mailer' => config('mail.default'),
        'host' => config('mail.mailers.smtp.host'),
        'port' => config('mail.mailers.smtp.port'),
        'encryption' => config('mail.mailers.smtp.encryption'),
        'username_set' => ! empty(config('mail.mailers.smtp.username')),
        'password_set' => ! empty(config('mail.mailers.smtp.password')),
        'from_address' => config('mail.from.address'),
        'from_name' => config('mail.from.name'),
        'env_mail_host_raw' => env('MAIL_HOST'),
        'env_mail_port_raw' => env('MAIL_PORT'),
    ]);
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/forgot-password', [PasswordResetController::class, 'createLinkRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createResetRequest'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Explicit model binding for hyphenated resource routes
    Route::model('teacher_subject', TeacherSubject::class);
    Route::model('enrollment', SubjectEnrollment::class);

    // ============================================
    // Admin Routes
    // ============================================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/{attendanceLog}/correct', [AdminAttendanceController::class, 'correct'])->name('attendance.correct');

        // Academic Management Resources
        Route::resource('faculties', FacultyController::class);
        Route::resource('courses', CourseController::class);
        Route::resource('subjects', SubjectController::class);
        Route::resource('teacher-subjects', TeacherSubjectController::class)->only(['index', 'create', 'store', 'destroy']);
        Route::resource('enrollments', SubjectEnrollmentController::class)->only(['index', 'create', 'store', 'destroy']);
        Route::get('/students/{student}/id-card', [StudentController::class, 'idCard'])->name('students.id-card');
        Route::resource('students', StudentController::class);
        Route::resource('teachers', TeacherController::class);
    });

    // ============================================
    // Teacher Routes
    // ============================================
    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/subjects', [TeacherDashboardController::class, 'subjects'])->name('subjects');

        Route::get('/sessions', [TeacherSessionController::class, 'index'])->name('sessions.index');
        Route::get('/sessions/{lectureSession}', [TeacherSessionController::class, 'show'])->name('sessions.show');
        Route::patch('/sessions/{lectureSession}/confirm', [LectureSessionController::class, 'confirm'])->name('sessions.confirm');
        Route::get('/sessions/{lectureSession}/attendance-report', [TeacherAttendanceReportController::class, 'show'])->name('sessions.attendance-report');
        Route::post('/attendance/{attendanceLog}/correct', [LectureSessionController::class, 'correctAttendance'])->name('attendance.correct');

        Route::prefix('sessions')->name('sessions.')->group(function () {
            Route::post('/{lectureSession}/start-scanning', [LectureSessionController::class, 'startScanning'])->name('start-scanning');
            Route::post('/{lectureSession}/complete', [LectureSessionController::class, 'complete'])->name('complete');
            Route::post('/{lectureSession}/cancel', [LectureSessionController::class, 'cancel'])->name('cancel');
            Route::post('/{lectureSession}/attendance', [LectureSessionController::class, 'processAttendance'])->name('attendance.store');
        });

        Route::prefix('subjects')->name('subjects.')->group(function () {
            Route::get('/{subject}/sessions/create', [LectureSessionController::class, 'create'])->name('sessions.create');
            Route::post('/{subject}/sessions', [LectureSessionController::class, 'store'])->name('sessions.store');
        });
    });

    // ============================================
    // Student Routes
    // ============================================
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [StudentProfileController::class, 'show'])->name('profile');
        Route::get('/attendance', [StudentAttendanceController::class, 'index'])->name('attendance');
        Route::get('/sessions/upcoming', [StudentSessionController::class, 'upcoming'])->name('sessions.upcoming');
    });
});

Route::get('/', function () {
    return redirect()->route('login');
});
