<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Models\Course;
use App\Models\Subject;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Subject::class);

        $subjects = Subject::with('course.faculty')->get();

        return view('admin.subjects.index', compact('subjects'));
    }

    public function create(): View
    {
        $this->authorize('create', Subject::class);

        $courses = Course::all();

        return view('admin.subjects.create', compact('courses'));
    }

    public function store(StoreSubjectRequest $request): RedirectResponse
    {
        Subject::create($request->validated());

        return redirect()->route('admin.subjects.index')->with('success', 'Subject created successfully.');
    }

    public function show(Subject $subject): View
    {
        $this->authorize('view', $subject);

        return view('admin.subjects.show', compact('subject'));
    }

    public function edit(Subject $subject): View
    {
        $this->authorize('update', $subject);

        $courses = Course::all();

        return view('admin.subjects.edit', compact('subject', 'courses'));
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        return redirect()->route('admin.subjects.index')->with('success', 'Subject updated successfully.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $this->authorize('delete', $subject);

        $blockingRecords = collect([
            'lecture sessions' => $subject->lectureSessions()->count(),
            'teacher assignments' => $subject->teachers()->count(),
            'student enrollments' => $subject->students()->count(),
        ])->filter();

        if ($blockingRecords->isNotEmpty()) {
            $details = $blockingRecords->map(fn (int $count, string $type): string => $count.' linked '.$type)->implode(' and ');

            return redirect()->route('admin.subjects.index')->with('warning', 'Cannot delete this subject because it still has '.$details.'. Reassign or delete those records first.');
        }

        try {
            $subject->delete();

            return redirect()->route('admin.subjects.index')->with('success', 'Subject deleted successfully.');
        } catch (QueryException $exception) {
            Log::warning('admin.subject.delete_failed', ['subject_id' => $subject->id, 'exception' => $exception]);

            return redirect()->route('admin.subjects.index')->with('warning', 'Cannot delete this subject because it is still referenced by other records. Reassign or delete those records first.');
        }
    }
}
