<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFacultyRequest;
use App\Http\Requests\UpdateFacultyRequest;
use App\Models\Faculty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Faculty::class);

        $faculties = Faculty::all();

        return view('admin.faculties.index', compact('faculties'));
    }

    public function create(): View
    {
        $this->authorize('create', Faculty::class);

        return view('admin.faculties.create');
    }

    public function store(StoreFacultyRequest $request): RedirectResponse
    {
        Faculty::create($request->validated());

        return redirect()->route('admin.faculties.index')->with('success', 'Faculty created successfully.');
    }

    public function show(Faculty $faculty): View
    {
        $this->authorize('view', $faculty);

        return view('admin.faculties.show', compact('faculty'));
    }

    public function edit(Faculty $faculty): View
    {
        $this->authorize('update', $faculty);

        return view('admin.faculties.edit', compact('faculty'));
    }

    public function update(UpdateFacultyRequest $request, Faculty $faculty): RedirectResponse
    {
        $faculty->update($request->validated());

        return redirect()->route('admin.faculties.index')->with('success', 'Faculty updated successfully.');
    }

    public function destroy(Faculty $faculty): RedirectResponse
    {
        $this->authorize('delete', $faculty);

        $blockingRecords = collect([
            'courses' => $faculty->courses()->count(),
            'teachers' => $faculty->teachers()->count(),
        ])->filter();

        if ($blockingRecords->isNotEmpty()) {
            $details = $blockingRecords->map(fn (int $count, string $type): string => $count.' linked '.$type)->implode(' and ');

            return redirect()->route('admin.faculties.index')->with('warning', 'Cannot delete this faculty because it still has '.$details.'. Reassign or delete those records first.');
        }

        try {
            $faculty->delete();

            return redirect()->route('admin.faculties.index')->with('success', 'Faculty deleted successfully.');
        } catch (QueryException $exception) {
            Log::warning('admin.faculty.delete_failed', ['faculty_id' => $faculty->id, 'exception' => $exception]);

            return redirect()->route('admin.faculties.index')->with('warning', 'Cannot delete this faculty because it is still referenced by other records. Reassign or delete those records first.');
        }
    }
}
