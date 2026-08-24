<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Mail\TeacherAccountMail;
use App\Models\Faculty;
use App\Models\Teacher;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class TeacherController extends Controller
{
    public function index(): View
    {
        $teachers = Teacher::with(['user', 'faculty'])->orderBy('staff_number')->paginate(25);

        return view('admin.teachers.index', compact('teachers'));
    }

    public function create(): View
    {
        return view('admin.teachers.create', ['faculties' => Faculty::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $password = (string) $data['staff_number'];
        $teacher = DB::transaction(function () use ($data, $password): Teacher {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => $password,
                'role' => UserRole::Teacher,
                'status' => UserStatus::Active,
            ]);

            return Teacher::create([
                'user_id' => $user->id,
                'staff_number' => $data['staff_number'],
                'faculty_id' => $data['faculty_id'],
            ]);
        });

        session()->flash('generated_credentials', [
            'email' => $teacher->user->email,
            'password' => $password,
        ]);

        try {
            $teacher->load('user');
            $pdfOutput = Pdf::loadView('pdf.teacher-credentials', [
                'teacher' => $teacher,
                'password' => $password,
            ])->output();

            Mail::to($teacher->user->email)->send(new TeacherAccountMail($teacher->user, $password, $pdfOutput));
        } catch (Throwable $exception) {
            Log::warning('teacher_setup.email_failed', [
                'teacher_id' => $teacher->id,
                'user_id' => $teacher->user_id,
                'exception' => $exception,
            ]);

            return redirect()->route('admin.teachers.index')
                ->with('warning', 'Teacher created. Credentials shown below (email failed to send).');
        }

        return redirect()->route('admin.teachers.index')->with('success', 'Teacher created and credentials emailed.');
    }

    public function show(Teacher $teacher): View
    {
        $teacher->load(['user', 'faculty', 'subjects']);

        return view('admin.teachers.show', compact('teacher'));
    }

    public function edit(Teacher $teacher): View
    {
        $teacher->load('user');

        return view('admin.teachers.edit', [
            'teacher' => $teacher,
            'faculties' => Faculty::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $data = $this->validated($request, $teacher);
        $teacher->update([
            'staff_number' => $data['staff_number'],
            'faculty_id' => $data['faculty_id'],
        ]);
        $teacher->user->update([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'status' => $request->boolean('active') ? UserStatus::Active : UserStatus::Inactive,
        ]);

        return redirect()->route('admin.teachers.index')->with('success', 'Teacher updated successfully.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        if ($teacher->lectureSessions()->exists() || $teacher->assignedSubjects()->exists()) {
            $teacher->user->update(['status' => UserStatus::Inactive]);

            return redirect()->route('admin.teachers.index')->with('success', 'Teacher has historical records and was deactivated instead of deleted.');
        }

        DB::transaction(function () use ($teacher): void {
            $user = $teacher->user;
            $teacher->delete();
            $user?->delete();
        });

        return redirect()->route('admin.teachers.index')->with('success', 'Teacher deleted successfully.');
    }

    private function validated(Request $request, ?Teacher $teacher = null): array
    {
        $teacherId = $teacher?->id;
        $userId = $teacher?->user_id;

        return $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$userId],
            'staff_number' => ['required', 'string', 'max:255', 'unique:teachers,staff_number,'.$teacherId],
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
        ]);
    }
}
