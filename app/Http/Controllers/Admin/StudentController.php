<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;

class StudentController extends Controller
{
    public function index(): View
    {
        $students = Student::with(['user', 'course.faculty'])->orderBy('student_number')->paginate(25);

        return view('admin.students.index', compact('students'));
    }

    public function create(): View
    {
        return view('admin.students.create', ['courses' => Course::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $student = DB::transaction(function () use ($data): Student {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => Str::random(40),
                'role' => UserRole::Student,
                'status' => UserStatus::Active,
            ]);

            return Student::create([
                'user_id' => $user->id,
                'student_number' => $data['student_number'],
                'course_id' => $data['course_id'],
            ]);
        });

        try {
            Password::sendResetLink(['email' => $student->user->email]);
        } catch (Throwable $exception) {
            Log::warning('student_setup.email_failed', [
                'student_id' => $student->id,
                'user_id' => $student->user_id,
                'exception' => $exception,
            ]);

            return redirect()->route('admin.students.index')
                ->with('warning', 'Student created, but the password setup link could not be sent.');
        }

        return redirect()->route('admin.students.index')->with('success', 'Student created and password setup link sent.');
    }

    public function show(Student $student): View
    {
        $student->load(['user', 'course.faculty', 'subjects']);

        return view('admin.students.show', compact('student'));
    }

    public function edit(Student $student): View
    {
        $student->load('user');

        return view('admin.students.edit', [
            'student' => $student,
            'courses' => Course::orderBy('name')->get(),
        ]);
    }

    public function idCard(Student $student): Response
    {
        $student->load(['user', 'course.faculty']);

        $qrCode = (string) QrCode::size(220)->format('svg')->generate($student->qr_code_token);
        $qrCodeDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrCode);

        $pdf = Pdf::loadView('admin.students.id-card', [
            'student' => $student,
            'qrCodeDataUri' => $qrCodeDataUri,
        ]);

        return $pdf->download('student-id-card-'.$student->student_number.'.pdf');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $this->validated($request, $student);
        $student->update([
            'student_number' => $data['student_number'],
            'course_id' => $data['course_id'],
        ]);
        $student->user->update([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'status' => $request->boolean('active') ? UserStatus::Active : UserStatus::Inactive,
        ]);

        return redirect()->route('admin.students.index')->with('success', 'Student updated successfully.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($student->attendanceLogs()->exists() || $student->enrollments()->exists()) {
            $student->user->update(['status' => UserStatus::Inactive]);

            return redirect()->route('admin.students.index')->with('success', 'Student has historical records and was deactivated instead of deleted.');
        }

        DB::transaction(function () use ($student): void {
            $user = $student->user;
            $student->delete();
            $user?->delete();
        });

        return redirect()->route('admin.students.index')->with('success', 'Student deleted successfully.');
    }

    private function validated(Request $request, ?Student $student = null): array
    {
        $studentId = $student?->id;
        $userId = $student?->user_id;

        return $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$userId],
            'student_number' => ['required', 'string', 'max:255', 'unique:students,student_number,'.$studentId],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
        ]);
    }
}
