<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherSubjectRequest;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\TeacherSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeacherSubjectController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Subject::class);

        $assignments = TeacherSubject::with('teacher.user', 'subject.course.faculty')->get();

        return view('admin.teacher-subjects.index', compact('assignments'));
    }

    public function create(): View
    {
        $this->authorize('create', TeacherSubject::class);

        $teachers = Teacher::with('user')->get();
        $subjects = Subject::with('course')->get();

        return view('admin.teacher-subjects.create', compact('teachers', 'subjects'));
    }

    public function store(StoreTeacherSubjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $subjectIds = collect($data['subject_ids'])->map(fn (int|string $id): int => (int) $id)->unique()->values();
        $existingSubjectIds = TeacherSubject::query()
            ->where('teacher_id', $data['teacher_id'])
            ->whereIn('subject_id', $subjectIds)
            ->pluck('subject_id');
        $newSubjectIds = $subjectIds->diff($existingSubjectIds);

        DB::transaction(function () use ($data, $newSubjectIds): void {
            foreach ($newSubjectIds as $subjectId) {
                TeacherSubject::create(['teacher_id' => $data['teacher_id'], 'subject_id' => $subjectId]);
            }
        });

        if ($newSubjectIds->isNotEmpty()) {
            $newSubjects = Subject::query()->whereIn('id', $newSubjectIds)->orderBy('name')->get();
            $teacher = Teacher::query()->findOrFail($data['teacher_id']);
            $teacherUserId = $teacher->user_id;

            SystemNotification::query()->create([
                'user_id' => $teacherUserId,
                'sender_id' => null,
                'announcement_id' => null,
                'lecture_session_id' => null,
                'attendance_warning_subject_id' => null,
                'title' => 'Subject assignment updated',
                'message' => 'You were assigned to the following subjects: '.$newSubjects->pluck('name')->implode(', ').'.',
                'type' => NotificationType::SubjectAssigned,
                'attendance_warning_threshold' => null,
                'is_read' => false,
            ]);
        }

        $skippedNames = Subject::query()->whereIn('id', $existingSubjectIds)->orderBy('name')->pluck('name');
        $message = 'Assigned to '.$newSubjectIds->count().' subjects.';
        if ($skippedNames->isNotEmpty()) {
            $message .= ' Already assigned to '.$skippedNames->count().' (skipped): '.$skippedNames->implode(', ').'.';
        }

        return redirect()->route('admin.teacher-subjects.index')->with('success', $message);
    }

    public function destroy(TeacherSubject $teacherSubject): RedirectResponse
    {
        $this->authorize('delete', $teacherSubject);

        $teacherSubject->delete();

        return redirect()->route('admin.teacher-subjects.index')->with('success', 'Teacher assignment removed successfully.');
    }
}
