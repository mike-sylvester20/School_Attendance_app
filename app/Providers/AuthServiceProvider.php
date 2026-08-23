<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AttendanceLog;
use App\Models\BroadcastAnnouncement;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Policies\AttendanceLogPolicy;
use App\Policies\BroadcastAnnouncementPolicy;
use App\Policies\LectureSessionPolicy;
use App\Policies\StudentPolicy;
use App\Policies\SubjectPolicy;
use App\Policies\SystemNotificationPolicy;
use App\Policies\TeacherPolicy;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Student::class => StudentPolicy::class,
        Teacher::class => TeacherPolicy::class,
        Subject::class => SubjectPolicy::class,
        LectureSession::class => LectureSessionPolicy::class,
        AttendanceLog::class => AttendanceLogPolicy::class,
        BroadcastAnnouncement::class => BroadcastAnnouncementPolicy::class,
        SystemNotification::class => SystemNotificationPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
