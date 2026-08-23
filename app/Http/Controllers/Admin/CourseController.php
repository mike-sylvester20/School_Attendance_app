<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Models\Faculty;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Course::class);

        $courses = Course::with('faculty')->get();

        return view('admin.courses.index', compact('courses'));
    }

    public function create(): View
    {
        $this->authorize('create', Course::class);

        $faculties = Faculty::all();

        return view('admin.courses.create', compact('faculties'));
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        Course::create($request->validated());

        return redirect()->route('admin.courses.index')->with('success', 'Course created successfully.');
    }

    public function show(Course $course): View
    {
        $this->authorize('view', $course);

        return view('admin.courses.show', compact('course'));
    }

    public function edit(Course $course): View
    {
        $this->authorize('update', $course);

        $faculties = Faculty::all();

        return view('admin.courses.edit', compact('course', 'faculties'));
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()->route('admin.courses.index')->with('success', 'Course updated successfully.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->authorize('delete', $course);

        $blockingRecords = collect([
            'subjects' => $course->subjects()->count(),
            'students' => $course->students()->count(),
        ])->filter();

        if ($blockingRecords->isNotEmpty()) {
            $details = $blockingRecords->map(fn (int $count, string $type): string => $count.' linked '.$type)->implode(' and ');

            return redirect()->route('admin.courses.index')->with('warning', 'Cannot delete this course because it still has '.$details.'. Reassign or delete those records first.');
        }

        try {
            $course->delete();

            return redirect()->route('admin.courses.index')->with('success', 'Course deleted successfully.');
        } catch (QueryException $exception) {
            Log::warning('admin.course.delete_failed', ['course_id' => $course->id, 'exception' => $exception]);

            return redirect()->route('admin.courses.index')->with('warning', 'Cannot delete this course because it is still referenced by other records. Reassign or delete those records first.');
        }
    }
}
