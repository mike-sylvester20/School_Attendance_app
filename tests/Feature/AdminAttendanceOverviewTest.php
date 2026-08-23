<?php

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

function createAdminOverviewContext(): array
{
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['course_id' => 1, 'name' => 'Algorithms', 'code' => 'CS201']);
    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'venue' => 'Room 101',
        'scheduled_at' => '2026-08-20 09:00:00',
    ]);

    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);

    return [$admin, $teacher, $subject, $session];
}

function createAdminOverviewStudent(string $firstName, string $lastName, string $studentNumber): Student
{
    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);

    return Student::factory()->create([
        'user_id' => $user->id,
        'student_number' => $studentNumber,
        'course_id' => 1,
    ]);
}

function createAdminOverviewLog(Student $student, LectureSession $session, AttendanceStatus $status, string $scannedAt): AttendanceLog
{
    return AttendanceLog::factory()->create([
        'student_id' => $student->id,
        'lecture_session_id' => $session->id,
        'status' => $status,
        'scanned_at' => $scannedAt,
    ]);
}

test('admin can access the attendance overview', function () {
    [$admin] = createAdminOverviewContext();

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertSee('Attendance Overview');
});

test('unauthenticated users cannot access the attendance overview', function () {
    $this->get(route('admin.attendance.index'))->assertRedirect('/login');
});

test('teachers and students cannot access the admin attendance overview', function () {
    [, $teacher] = createAdminOverviewContext();
    $student = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);

    $this->actingAs($teacher->user)->get(route('admin.attendance.index'))->assertForbidden();
    $this->actingAs($student)->get(route('admin.attendance.index'))->assertForbidden();
});

test('inactive admin cannot access the attendance overview', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Inactive]);

    $this->actingAs($admin)->get(route('admin.attendance.index'))->assertRedirect('/login');
});

test('overview displays records and accurate status counts across the system', function () {
    [$admin, $teacher, $subject, $session] = createAdminOverviewContext();
    $otherTeacher = Teacher::factory()->create();
    $otherSubject = Subject::factory()->create(['course_id' => 1, 'name' => 'Networks', 'code' => 'CS301']);
    $otherSession = LectureSession::factory()->create([
        'teacher_id' => $otherTeacher->id,
        'subject_id' => $otherSubject->id,
        'scheduled_at' => '2026-08-21 10:00:00',
    ]);
    $present = createAdminOverviewStudent('Ada', 'Present', 'STD00001');
    $absent = createAdminOverviewStudent('Ben', 'Absent', 'STD00002');
    $excused = createAdminOverviewStudent('Cara', 'Excused', 'STD00003');
    $other = createAdminOverviewStudent('Other', 'Teacher', 'STD00004');

    createAdminOverviewLog($present, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');
    createAdminOverviewLog($absent, $session, AttendanceStatus::Absent, '2026-08-20 09:16:00');
    createAdminOverviewLog($excused, $session, AttendanceStatus::Excused, '2026-08-20 09:17:00');
    createAdminOverviewLog($other, $otherSession, AttendanceStatus::Present, '2026-08-21 10:15:00');

    $response = $this->actingAs($admin)->get(route('admin.attendance.index'));

    $response->assertOk()
        ->assertSee('Ada Present')
        ->assertSee('STD00001')
        ->assertSee('Algorithms')
        ->assertSee('CS201')
        ->assertSee('Default Course')
        ->assertSee('Default Faculty')
        ->assertSee($teacher->user->first_name.' '.$teacher->user->last_name)
        ->assertSee('2026-08-20 09:00')
        ->assertSee('2026-08-20 09:15')
        ->assertSee('Networks')
        ->assertSee('Other Teacher')
        ->assertSee('>2<', false)
        ->assertSee('>1<', false)
        ->assertSee('>4<', false);
});

test('admin supplied IDs cannot change the overview scope', function () {
    [$admin, , , $session] = createAdminOverviewContext();

    $response = $this->actingAs($admin)->get(route('admin.attendance.index', [
        'admin_id' => 999999,
        'student_id' => 999999,
        'teacher_id' => 999999,
        'lectureSession' => $session->id,
    ]));

    $response->assertOk()->assertSee('Attendance Overview');
});

test('overview does not expose internal IDs or QR tokens', function () {
    [$admin, , , $session] = createAdminOverviewContext();
    $student = createAdminOverviewStudent('Private', 'Student', 'STD00005');
    createAdminOverviewLog($student, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertDontSee($student->qr_code_token)
        ->assertDontSee('student_id')
        ->assertDontSee('lecture_session_id');
});

test('empty attendance database displays an empty state', function () {
    [$admin] = createAdminOverviewContext();

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertSee('No attendance records are available.');
});

test('admin attendance overview is read only', function () {
    [$admin] = createAdminOverviewContext();

    $this->actingAs($admin)
        ->postJson(route('admin.attendance.index'), ['status' => AttendanceStatus::Absent->value])
        ->assertStatus(405);
});

test('viewing the overview does not modify attendance records', function () {
    [$admin, , , $session] = createAdminOverviewContext();
    $student = createAdminOverviewStudent('Stable', 'Record', 'STD00006');
    $attendance = createAdminOverviewLog($student, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');

    $this->actingAs($admin)->get(route('admin.attendance.index'))->assertOk();

    expect($attendance->fresh()->status)->toBe(AttendanceStatus::Present);
});

test('date filters use the session scheduled date and preserve filter state', function () {
    [$admin, , , $session] = createAdminOverviewContext();
    $student = createAdminOverviewStudent('Date', 'Filter', 'STD00007');
    $session->update(['scheduled_at' => '2026-08-20 09:00:00']);
    createAdminOverviewLog($student, $session, AttendanceStatus::Present, '2026-08-25 09:00:00');

    $response = $this->actingAs($admin)->get(route('admin.attendance.index', [
        'from' => '2026-08-20',
        'to' => '2026-08-20',
    ]));

    $response->assertOk()
        ->assertSee('Date Filter')
        ->assertSee('value="2026-08-20"', false);
});

test('faculty course and subject filters combine with AND semantics', function () {
    [$admin, , $subject, $session] = createAdminOverviewContext();
    $otherFaculty = Faculty::create(['name' => 'Other Faculty', 'code' => 'FAC002']);
    $otherCourse = Course::create(['faculty_id' => $otherFaculty->id, 'name' => 'Other Course', 'code' => 'CRS002']);
    $otherSubject = Subject::factory()->create(['course_id' => $otherCourse->id, 'name' => 'Other Subject', 'code' => 'CS401']);
    $otherTeacher = Teacher::factory()->create();
    $otherSession = LectureSession::factory()->create([
        'teacher_id' => $otherTeacher->id,
        'subject_id' => $otherSubject->id,
    ]);
    $student = createAdminOverviewStudent('Filter', 'Target', 'STD00008');
    $otherStudent = createAdminOverviewStudent('Filter', 'Other', 'STD00009');
    createAdminOverviewLog($student, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');
    createAdminOverviewLog($otherStudent, $otherSession, AttendanceStatus::Present, '2026-08-21 09:15:00');

    $response = $this->actingAs($admin)->get(route('admin.attendance.index', [
        'faculty_id' => 1,
        'course_id' => 1,
        'subject_id' => $subject->id,
    ]));

    $response->assertOk()
        ->assertSee('Filter Target')
        ->assertDontSee('Filter Other')
        ->assertDontSee('Other Subject</td>', false);
});

test('invalid filter values and reversed dates are rejected', function (array $filters) {
    [$admin] = createAdminOverviewContext();

    $this->actingAs($admin)
        ->get(route('admin.attendance.index', $filters))
        ->assertRedirect()
        ->assertSessionHasErrors();
})->with([
    'invalid date' => [['from' => 'not-a-date']],
    'invalid faculty' => [['faculty_id' => 999999]],
    'invalid course' => [['course_id' => 999999]],
    'invalid subject' => [['subject_id' => 999999]],
    'reversed dates' => [['from' => '2026-08-21', 'to' => '2026-08-20']],
]);

test('pagination uses 25 records while summary counts cover the full filtered dataset', function () {
    [$admin, , , $session] = createAdminOverviewContext();

    for ($index = 1; $index <= 26; $index++) {
        $student = createAdminOverviewStudent('Paged', 'Student '.$index, 'STD'.str_pad((string) (10000 + $index), 5, '0', STR_PAD_LEFT));
        createAdminOverviewLog($student, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');
    }

    $response = $this->actingAs($admin)->get(route('admin.attendance.index'));

    $response->assertOk()
        ->assertSee('>26<', false)
        ->assertSee('page=2', false);
});
