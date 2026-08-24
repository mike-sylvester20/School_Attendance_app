<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Mail\StudentAccountMail;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Throwable;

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
        $password = (string) $data['student_number'];
        $student = DB::transaction(function () use ($data, $password): Student {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => $password,
                'role' => UserRole::Student,
                'status' => UserStatus::Active,
            ]);

            return Student::create([
                'user_id' => $user->id,
                'student_number' => $data['student_number'],
                'course_id' => $data['course_id'],
            ]);
        });

        session()->flash('generated_credentials', [
            'email' => $student->user->email,
            'password' => $password,
        ]);

        try {
            $student->load('user');
            $qrCodeDataUri = $this->qrCodeDataUri($student->qr_code_token);
            $pdfOutput = Pdf::loadView('pdf.student-credentials', [
                'student' => $student,
                'password' => $password,
                'qrCodeDataUri' => $qrCodeDataUri,
            ])->output();

            Mail::to($student->user->email)->send(new StudentAccountMail($student->user, $password, $pdfOutput));
        } catch (Throwable $exception) {
            Log::warning('student_setup.email_failed', [
                'student_id' => $student->id,
                'user_id' => $student->user_id,
                'exception' => $exception,
            ]);

            return redirect()->route('admin.students.index')
                ->with('warning', 'Student created. Credentials shown below (email failed to send).');
        }

        return redirect()->route('admin.students.index')->with('success', 'Student created and credentials emailed.');
    }

    private function qrCodeDataUri(string $token): string
    {
        if (extension_loaded('imagick')) {
            $qrCode = (string) QrCode::format('png')->size(220)->generate($token);

            return 'data:image/png;base64,'.base64_encode($qrCode);
        }

        $matrix = Encoder::encode($token, ErrorCorrectionLevel::M())->getMatrix();
        $moduleCount = $matrix->getWidth();
        $scale = max(1, intdiv(220, $moduleCount + 8));
        $imageSize = ($moduleCount + 8) * $scale;
        $image = imagecreatetruecolor($imageSize, $imageSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);

        foreach ($matrix->getArray() as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                if ($value === 1) {
                    imagefilledrectangle(
                        $image,
                        ($columnIndex + 4) * $scale,
                        ($rowIndex + 4) * $scale,
                        ($columnIndex + 5) * $scale - 1,
                        ($rowIndex + 5) * $scale - 1,
                        $black,
                    );
                }
            }
        }

        ob_start();
        imagepng($image);
        $qrCode = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode((string) $qrCode);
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
