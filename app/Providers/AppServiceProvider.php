<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\Faculty;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\TeacherSubject;
use App\Policies\CoursePolicy;
use App\Policies\FacultyPolicy;
use App\Policies\SubjectEnrollmentPolicy;
use App\Policies\SubjectPolicy;
use App\Policies\TeacherSubjectPolicy;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        if (app()->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }
    }

    protected function registerPolicies(): void
    {
        \Illuminate\Support\Facades\Gate::policy(Faculty::class, FacultyPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(Course::class, CoursePolicy::class);
        \Illuminate\Support\Facades\Gate::policy(Subject::class, SubjectPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(TeacherSubject::class, TeacherSubjectPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(SubjectEnrollment::class, SubjectEnrollmentPolicy::class);
    }
}
