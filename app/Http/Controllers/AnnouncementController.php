<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AnnouncementCategory;
use App\Enums\UserRole;
use App\Http\Requests\AnnouncementRequest;
use App\Models\BroadcastAnnouncement;
use App\Models\LectureSession;
use App\Models\Subject;
use App\Services\AnnouncementNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $announcements = BroadcastAnnouncement::query()
            ->with(['teacher.user', 'subject.course', 'lectureSession.subject'])
            ->where(function ($query) use ($user): void {
                $query->where(function ($generalQuery): void {
                    $generalQuery->whereNull('subject_id')
                        ->whereNull('lecture_session_id');
                });

                if ($user->role === UserRole::Admin) {
                    return;
                }

                if ($user->role === UserRole::Teacher && $user->teacher) {
                    $query->orWhere('teacher_id', $user->teacher->id)
                        ->orWhereHas('subject', function ($subjectQuery) use ($user): void {
                            $subjectQuery->whereHas('teachers', function ($teacherQuery) use ($user): void {
                                $teacherQuery->whereKey($user->teacher->id);
                            });
                        })
                        ->orWhereHas('lectureSession', function ($sessionQuery) use ($user): void {
                            $sessionQuery->where('teacher_id', $user->teacher->id);
                        });

                    return;
                }

                if ($user->role === UserRole::Student && $user->student) {
                    $query->orWhereHas('subject', function ($subjectQuery) use ($user): void {
                        $subjectQuery->whereHas('students', function ($studentQuery) use ($user): void {
                            $studentQuery->whereKey($user->student->id);
                        });
                    })
                        ->orWhereHas('lectureSession', function ($sessionQuery) use ($user): void {
                            $sessionQuery->whereHas('subject.students', function ($studentQuery) use ($user): void {
                                $studentQuery->whereKey($user->student->id);
                            });
                        });
                }
            })
            ->latest()
            ->paginate(20);

        return view('announcements.index', compact('announcements'));
    }

    public function show(BroadcastAnnouncement $announcement): View
    {
        $this->authorize('view', $announcement);
        $announcement->load(['teacher.user', 'subject.course', 'lectureSession.subject']);

        return view('announcements.show', compact('announcement'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', BroadcastAnnouncement::class);

        return view('announcements.create', $this->formOptions($request));
    }

    public function store(AnnouncementRequest $request, AnnouncementNotifier $notifier): RedirectResponse
    {
        $this->authorize('create', BroadcastAnnouncement::class);
        $this->validateScope($request);

        $user = $request->user();
        $announcement = BroadcastAnnouncement::create([
            ...$request->validated(),
            'teacher_id' => $user->role === UserRole::Teacher ? $user->teacher->id : null,
        ]);
        $notifier->deliver($announcement, $user);

        return redirect()->route('announcements.index')->with('success', 'Announcement created successfully.');
    }

    public function edit(Request $request, BroadcastAnnouncement $announcement): View
    {
        $this->authorize('update', $announcement);

        return view('announcements.edit', [
            ...$this->formOptions($request),
            'announcement' => $announcement,
        ]);
    }

    public function update(AnnouncementRequest $request, BroadcastAnnouncement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);
        $this->validateScope($request);
        $announcement->update($request->validated());

        return redirect()->route('announcements.show', $announcement)->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Request $request, BroadcastAnnouncement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);
        $announcement->delete();

        return redirect()->route('announcements.index')->with('success', 'Announcement deleted successfully.');
    }

    private function formOptions(Request $request): array
    {
        $user = $request->user();
        $subjects = $user->role === UserRole::Admin
            ? Subject::query()->with('course')->orderBy('name')->get()
            : $user->teacher->subjects()->with('course')->orderBy('name')->get();
        $sessions = $user->role === UserRole::Admin
            ? LectureSession::query()->with('subject')->orderByDesc('scheduled_at')->get()
            : $user->teacher->lectureSessions()->with('subject')->orderByDesc('scheduled_at')->get();

        return [
            'subjects' => $subjects,
            'sessions' => $sessions,
            'categories' => AnnouncementCategory::cases(),
        ];
    }

    private function validateScope(AnnouncementRequest $request): void
    {
        $user = $request->user();
        $subjectId = $request->validated('subject_id');
        $sessionId = $request->validated('lecture_session_id');

        if ($user->role === UserRole::Admin) {
            return;
        }

        if (! $subjectId && ! $sessionId) {
            throw ValidationException::withMessages([
                'subject_id' => 'Teachers must scope announcements to a subject or lecture session.',
            ]);
        }

        $teacher = $user->teacher;

        if ($subjectId && ! $teacher->subjects()->whereKey($subjectId)->exists()) {
            throw ValidationException::withMessages([
                'subject_id' => 'You may only announce for subjects you teach.',
            ]);
        }

        if ($sessionId) {
            $session = LectureSession::query()->findOrFail($sessionId);

            if ($session->teacher_id !== $teacher->id) {
                throw ValidationException::withMessages([
                    'lecture_session_id' => 'You may only announce for sessions you own.',
                ]);
            }

            if ($subjectId && $session->subject_id !== (int) $subjectId) {
                throw ValidationException::withMessages([
                    'lecture_session_id' => 'The selected session does not belong to the selected subject.',
                ]);
            }
        }
    }
}
