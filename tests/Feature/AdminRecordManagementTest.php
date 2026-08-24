<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\StudentAccountMail;
use App\Mail\TeacherAccountMail;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherSubject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function adminRecordManager(): User
{
    return User::factory()->admin()->create();
}

function recordFacultyCourse(): array
{
    $faculty = Faculty::factory()->create();
    $course = Course::factory()->create(['faculty_id' => $faculty->id]);

    return [$faculty, $course];
}

test('admin can create a student, generate its QR token, and send setup notification', function () {
    Notification::fake();
    Mail::fake();
    [$faculty, $course] = recordFacultyCourse();
    $admin = adminRecordManager();

    $response = $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Ada', 'last_name' => 'Student', 'email' => 'ada@example.com',
        'student_number' => 'STD90001', 'course_id' => $course->id,
    ]);

    $response->assertRedirect(route('admin.students.index'));
    $response->assertSessionHas('generated_credentials', [
        'email' => 'ada@example.com',
        'password' => 'STD90001',
    ]);
    $student = Student::where('student_number', 'STD90001')->firstOrFail();
    expect($student->qr_code_token)->toMatch('/\A[A-Za-z0-9]{16}\z/');
    expect($student->user->role)->toBe(UserRole::Student);
    $this->assertDatabaseHas('users', ['email' => 'ada@example.com', 'status' => UserStatus::Active->value]);
    Mail::assertSent(StudentAccountMail::class, fn (StudentAccountMail $mail): bool => $mail->user->email === 'ada@example.com'
        && $mail->password !== ''
        && $mail->pdfOutput !== '');
});

test('student creation succeeds with a warning when setup email delivery fails', function () {
    Log::spy();
    Mail::shouldReceive('to')->once()->andReturnSelf();
    Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP authentication failed.'));
    [$faculty, $course] = recordFacultyCourse();
    $admin = adminRecordManager();

    $response = $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Ada', 'last_name' => 'Student', 'email' => 'ada.failed@example.com',
        'student_number' => 'STD90003', 'course_id' => $course->id,
    ]);

    $response->assertRedirect(route('admin.students.index'))
        ->assertSessionHas('warning', 'Student created. Credentials shown below (email failed to send).')
        ->assertSessionHas('generated_credentials', [
            'email' => 'ada.failed@example.com',
            'password' => 'STD90003',
        ]);
    $this->assertDatabaseHas('users', ['email' => 'ada.failed@example.com']);
    $this->assertDatabaseHas('students', ['student_number' => 'STD90003']);
    Log::shouldHaveReceived('warning')->once();
});

test('admin can download a student id card as a pdf', function () {
    [$faculty, $course] = recordFacultyCourse();
    $admin = adminRecordManager();
    $student = Student::factory()->create(['course_id' => $course->id]);

    $response = $this->actingAs($admin)->get(route('admin.students.id-card', $student));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
});

test('student id card PDF does not expose the raw QR token and retains the QR image', function () {
    [$faculty, $course] = recordFacultyCourse();
    $admin = adminRecordManager();
    $student = Student::factory()->create(['course_id' => $course->id, 'student_number' => 'STD-PDF-001']);

    $response = $this->actingAs($admin)->get(route('admin.students.id-card', $student));
    $pdfContent = $response->getContent();
    preg_match_all('/\/Filter \/FlateDecode.*?stream\r?\n(.*?)\r?\nendstream/s', $pdfContent, $streamMatches);
    $extractedPdfText = collect($streamMatches[1] ?? [])
        ->map(fn (string $stream): string => (string) @gzuncompress($stream))
        ->implode(' ');
    preg_match_all('/BT(.*?)ET/s', $extractedPdfText, $textObjects);
    $visiblePdfText = implode(' ', $textObjects[1] ?? []);

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($visiblePdfText)->not->toContain($student->qr_code_token)
        ->and($extractedPdfText)->not->toBeEmpty()
        ->and(substr_count($extractedPdfText, ' m '))->toBeGreaterThan(20);
});

test('non-admin users cannot download a student id card', function () {
    [$faculty, $course] = recordFacultyCourse();
    $student = Student::factory()->create(['course_id' => $course->id]);

    $this->actingAs($student->user)->get(route('admin.students.id-card', $student))->assertForbidden();

    $teacherUser = User::factory()->teacher()->create();
    $this->actingAs($teacherUser)->get(route('admin.students.id-card', $student))->assertForbidden();
});

test('admin can edit a student and deactivate or reactivate the account', function () {
    [$faculty, $course] = recordFacultyCourse();
    $student = Student::factory()->create(['course_id' => $course->id]);
    $admin = adminRecordManager();

    $this->actingAs($admin)->put(route('admin.students.update', $student), [
        'first_name' => 'Updated', 'last_name' => 'Student', 'email' => 'updated.student@example.com',
        'student_number' => 'STD90002', 'course_id' => $course->id,
    ])->assertRedirect(route('admin.students.index'));
    expect($student->fresh()->user->status)->toBe(UserStatus::Inactive);
    expect($student->fresh()->student_number)->toBe('STD90002');

    $this->actingAs($admin)->put(route('admin.students.update', $student), [
        'first_name' => 'Updated', 'last_name' => 'Student', 'email' => 'updated.student@example.com',
        'student_number' => 'STD90002', 'course_id' => $course->id, 'active' => '1',
    ]);
    expect($student->fresh()->user->status)->toBe(UserStatus::Active);
});

test('student with history is deactivated instead of deleted', function () {
    [$faculty, $course] = recordFacultyCourse();
    $student = Student::factory()->create(['course_id' => $course->id]);
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['course_id' => $course->id]);
    $session = LectureSession::factory()->create(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);
    AttendanceLog::factory()->create(['student_id' => $student->id, 'lecture_session_id' => $session->id]);

    $this->actingAs(adminRecordManager())->delete(route('admin.students.destroy', $student))
        ->assertRedirect(route('admin.students.index'));
    expect($student->fresh()->user->status)->toBe(UserStatus::Inactive);
    expect(Student::find($student->id))->not->toBeNull();
});

test('student without history can be deleted with its account', function () {
    [$faculty, $course] = recordFacultyCourse();
    $student = Student::factory()->create(['course_id' => $course->id]);
    $userId = $student->user_id;

    $this->actingAs(adminRecordManager())->delete(route('admin.students.destroy', $student));
    $this->assertDatabaseMissing('students', ['id' => $student->id]);
    $this->assertDatabaseMissing('users', ['id' => $userId]);
});

test('admin can create, edit, and deactivate a teacher', function () {
    Mail::fake();
    [$faculty] = recordFacultyCourse();
    $admin = adminRecordManager();

    $this->actingAs($admin)->post(route('admin.teachers.store'), [
        'first_name' => 'Grace', 'last_name' => 'Teacher', 'email' => 'grace@example.com',
        'staff_number' => 'STF9001', 'faculty_id' => $faculty->id,
    ])->assertRedirect(route('admin.teachers.index'));
    $this->assertEquals([
        'email' => 'grace@example.com',
        'password' => 'STF9001',
    ], session('generated_credentials'));
    $teacher = Teacher::where('staff_number', 'STF9001')->firstOrFail();
    Mail::assertSent(TeacherAccountMail::class, fn (TeacherAccountMail $mail): bool => $mail->user->email === 'grace@example.com'
        && $mail->password !== ''
        && $mail->pdfOutput !== '');

    $this->actingAs($admin)->put(route('admin.teachers.update', $teacher), [
        'first_name' => 'Grace', 'last_name' => 'Updated', 'email' => 'grace.updated@example.com',
        'staff_number' => 'STF9002', 'faculty_id' => $faculty->id,
    ])->assertRedirect(route('admin.teachers.index'));
    expect($teacher->fresh()->user->status)->toBe(UserStatus::Inactive);
    expect($teacher->fresh()->staff_number)->toBe('STF9002');
});

test('teacher creation succeeds with a warning when setup email delivery fails', function () {
    Log::spy();
    Mail::shouldReceive('to')->once()->andReturnSelf();
    Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP authentication failed.'));
    [$faculty] = recordFacultyCourse();
    $admin = adminRecordManager();

    $response = $this->actingAs($admin)->post(route('admin.teachers.store'), [
        'first_name' => 'Grace', 'last_name' => 'Teacher', 'email' => 'grace.failed@example.com',
        'staff_number' => 'STF9003', 'faculty_id' => $faculty->id,
    ]);

    $response->assertRedirect(route('admin.teachers.index'))
        ->assertSessionHas('warning', 'Teacher created. Credentials shown below (email failed to send).')
        ->assertSessionHas('generated_credentials', [
            'email' => 'grace.failed@example.com',
            'password' => 'STF9003',
        ]);
    $this->assertDatabaseHas('users', ['email' => 'grace.failed@example.com']);
    $this->assertDatabaseHas('teachers', ['staff_number' => 'STF9003']);
    Log::shouldHaveReceived('warning')->once();
});

test('teacher with assignments or sessions is deactivated instead of deleted', function () {
    [$faculty, $course] = recordFacultyCourse();
    $teacher = Teacher::factory()->create(['faculty_id' => $faculty->id]);
    $subject = Subject::factory()->create(['course_id' => $course->id]);
    TeacherSubject::create(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);

    $this->actingAs(adminRecordManager())->delete(route('admin.teachers.destroy', $teacher));
    expect($teacher->fresh()->user->status)->toBe(UserStatus::Inactive);
    expect(Teacher::find($teacher->id))->not->toBeNull();
});

test('only admins can access student and teacher record management', function () {
    [$faculty, $course] = recordFacultyCourse();
    $student = User::factory()->student()->create();
    $teacher = User::factory()->teacher()->create();

    foreach ([$student, $teacher] as $user) {
        $this->actingAs($user)->get(route('admin.students.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.teachers.index'))->assertForbidden();
    }

    Auth::logout();
    $this->get(route('admin.students.index'))->assertRedirect('/login');
    $this->get(route('admin.teachers.index'))->assertRedirect('/login');
});
