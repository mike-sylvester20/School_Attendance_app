<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectEnrollmentRequest;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\SystemNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SubjectEnrollmentController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Subject::class);

        $enrollments = SubjectEnrollment::with('student.user', 'subject.course')->get();

        return view('admin.enrollments.index', compact('enrollments'));
    }

    public function create(): View
    {
        $this->authorize('create', SubjectEnrollment::class);

        $students = Student::with('user', 'course')->get();
        $subjects = Subject::with('course')->get();

        return view('admin.enrollments.create', compact('students', 'subjects'));
    }

    public function store(StoreSubjectEnrollmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $subjectIds = collect($data['subject_ids'])->map(fn (int|string $id): int => (int) $id)->unique()->values();
        $existingSubjectIds = SubjectEnrollment::query()
            ->where('student_id', $data['student_id'])
            ->whereIn('subject_id', $subjectIds)
            ->pluck('subject_id');
        $newSubjectIds = $subjectIds->diff($existingSubjectIds);

        DB::transaction(function () use ($data, $newSubjectIds): void {
            foreach ($newSubjectIds as $subjectId) {
                SubjectEnrollment::create(['student_id' => $data['student_id'], 'subject_id' => $subjectId]);
            }
        });

        if ($newSubjectIds->isNotEmpty()) {
            $newSubjects = Subject::query()->whereIn('id', $newSubjectIds)->orderBy('name')->get();
            $student = Student::query()->findOrFail($data['student_id']);

            SystemNotification::query()->create([
                'user_id' => $student->user_id,
                'sender_id' => null,
                'announcement_id' => null,
                'lecture_session_id' => null,
                'attendance_warning_subject_id' => null,
                'title' => 'Enrollment updated',
                'message' => 'You were enrolled in the following subjects: '.$newSubjects->pluck('name')->implode(', ').'.',
                'type' => NotificationType::SubjectEnrolled,
                'attendance_warning_threshold' => null,
                'is_read' => false,
            ]);
        }

        $skippedNames = Subject::query()->whereIn('id', $existingSubjectIds)->orderBy('name')->pluck('name');
        $message = 'Enrolled in '.$newSubjectIds->count().' subjects.';
        if ($skippedNames->isNotEmpty()) {
            $message .= ' Already enrolled in '.$skippedNames->count().' (skipped): '.$skippedNames->implode(', ').'.';
        }

        return redirect()->route('admin.enrollments.index')->with('success', $message);
    }

    public function destroy(SubjectEnrollment $enrollment): RedirectResponse
    {
        $this->authorize('delete', $enrollment);

        $enrollment->delete();

        return redirect()->route('admin.enrollments.index')->with('success', 'Student enrollment removed successfully.');
    }
}
