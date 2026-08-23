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

function createTeacherReportContext(): array
{
    $teacher = Teacher::factory()->create();
    $otherTeacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['course_id' => 1, 'name' => 'Algorithms', 'code' => 'CS201']);
    $otherSubject = Subject::factory()->create(['course_id' => 1, 'name' => 'Networks', 'code' => 'CS301']);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'venue' => 'Room 101',
        'scheduled_at' => '2026-08-20 09:00:00',
    ]);
    $otherSession = LectureSession::factory()->create([
        'teacher_id' => $otherTeacher->id,
        'subject_id' => $otherSubject->id,
        'venue' => 'Room 202',
        'scheduled_at' => '2026-08-21 09:00:00',
    ]);

    return [$teacher, $session, $otherSession];
}

function createTeacherReportStudent(string $firstName, string $lastName, string $studentNumber): Student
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

function createTeacherReportLog(Student $student, LectureSession $session, AttendanceStatus $status, string $scannedAt): AttendanceLog
{
    return AttendanceLog::factory()->create([
        'student_id' => $student->id,
        'lecture_session_id' => $session->id,
        'status' => $status,
        'scanned_at' => $scannedAt,
    ]);
}

test('owner teacher can view their session attendance report', function () {
    [$teacher, $session] = createTeacherReportContext();

    $response = $this->actingAs($teacher->user)->get(route('teacher.sessions.attendance-report', $session));

    $response->assertOk()
        ->assertSee('Session Attendance')
        ->assertSee('Algorithms')
        ->assertSee('CS201');
});

test('unauthenticated users cannot view the attendance report', function () {
    [, $session] = createTeacherReportContext();

    $this->get(route('teacher.sessions.attendance-report', $session))->assertRedirect('/login');
});

test('students and admins cannot view teacher attendance reports', function () {
    [, $session] = createTeacherReportContext();
    $student = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);

    $this->actingAs($student)->get(route('teacher.sessions.attendance-report', $session))->assertForbidden();
    $this->actingAs($admin)->get(route('teacher.sessions.attendance-report', $session))->assertForbidden();
});

test('teacher cannot view another teachers session report', function () {
    [$teacher, , $otherSession] = createTeacherReportContext();

    $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.attendance-report', $otherSession))
        ->assertForbidden();
});

test('nonexistent session returns 404', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($teacher->user)
        ->get('/teacher/sessions/999999/attendance-report')
        ->assertNotFound();
});

test('report displays session and attendance details with accurate counts', function () {
    [$teacher, $session, $otherSession] = createTeacherReportContext();
    $present = createTeacherReportStudent('Ada', 'Present', 'STD00001');
    $absent = createTeacherReportStudent('Ben', 'Absent', 'STD00002');
    $excused = createTeacherReportStudent('Cara', 'Excused', 'STD00003');
    $other = createTeacherReportStudent('Other', 'Session', 'STD00004');

    createTeacherReportLog($present, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');
    createTeacherReportLog($absent, $session, AttendanceStatus::Absent, '2026-08-20 09:16:00');
    createTeacherReportLog($excused, $session, AttendanceStatus::Excused, '2026-08-20 09:17:00');
    createTeacherReportLog($other, $otherSession, AttendanceStatus::Present, '2026-08-21 09:15:00');

    $response = $this->actingAs($teacher->user)->get(route('teacher.sessions.attendance-report', $session));

    $response->assertOk()
        ->assertSee('Algorithms')
        ->assertSee('CS201')
        ->assertSee('Default Course')
        ->assertSee('2026-08-20 09:00')
        ->assertSee('Room 101')
        ->assertSee('Ada Present')
        ->assertSee('STD00001')
        ->assertSee('Present')
        ->assertSee('2026-08-20 09:15')
        ->assertSee('Ben Absent')
        ->assertSee('Cara Excused')
        ->assertSee('>1<', false)
        ->assertSee('>1<', false)
        ->assertSee('>1<', false)
        ->assertSee('>3<', false)
        ->assertDontSee('Other Session')
        ->assertDontSee('STD00004');
});

    test('report renders visible status badges and integrated correction controls', function () {
        [$teacher, $session] = createTeacherReportContext();
        $student = createTeacherReportStudent('Badge', 'Student', 'STD00010');
        $session->update(['session_status' => \App\Enums\SessionStatus::Completed]);
        $log = createTeacherReportLog($student, $session, AttendanceStatus::Excused, '2026-08-20 09:15:00');

        $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.attendance-report', $session))
        ->assertOk()
        ->assertSee('status-badge--excused', false)
        ->assertSee('correction-form', false)
        ->assertSee(route('teacher.attendance.correct', $log), false)
        ->assertSee('Correction reason');
    });

test('report displays an empty state for sessions without attendance', function () {
    [$teacher, $session] = createTeacherReportContext();

    $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.attendance-report', $session))
        ->assertOk()
        ->assertSee('No attendance records have been recorded for this session.');
});

test('report filters attendance rows by status and student search', function () {
    [$teacher, $session] = createTeacherReportContext();
    $present = createTeacherReportStudent('Ada', 'Present', 'STD00001');
    $absent = createTeacherReportStudent('Ben', 'Absent', 'STD00002');
    createTeacherReportLog($present, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');
    createTeacherReportLog($absent, $session, AttendanceStatus::Absent, '2026-08-20 09:16:00');

    $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.attendance-report', $session).'?status=present&search=Ada')
        ->assertOk()
        ->assertSee('Ada Present')
        ->assertDontSee('Ben Absent')
        ->assertSee('value="present"', false)
        ->assertSee('value="Ada"', false);
});

test('report filters attendance rows by every valid status', function (AttendanceStatus $status) {
    [$teacher, $session] = createTeacherReportContext();
    $matching = createTeacherReportStudent('Matching', $status->label(), 'STD00006');
    $other = createTeacherReportStudent('Other', 'Status', 'STD00007');
    createTeacherReportLog($matching, $session, $status, '2026-08-20 09:15:00');
    createTeacherReportLog($other, $session, $status === AttendanceStatus::Present ? AttendanceStatus::Absent : AttendanceStatus::Present, '2026-08-20 09:16:00');

    $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.attendance-report', $session).'?status='.$status->value)
        ->assertOk()
        ->assertSee('Matching '.$status->label())
        ->assertDontSee('Other Status');
})->with(AttendanceStatus::cases());

test('invalid report status filter shows all attendance rows', function () {
    [$teacher, $session] = createTeacherReportContext();
    $present = createTeacherReportStudent('Ada', 'Present', 'STD00008');
    $absent = createTeacherReportStudent('Ben', 'Absent', 'STD00009');
    createTeacherReportLog($present, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');
    createTeacherReportLog($absent, $session, AttendanceStatus::Absent, '2026-08-20 09:16:00');

    $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.attendance-report', $session).'?status=garbage')
        ->assertOk()
        ->assertSee('Ada Present')
        ->assertSee('Ben Absent');
});

test('teacher and student IDs cannot change the report scope', function () {
    [$teacher, $session, $otherSession] = createTeacherReportContext();

    $response = $this->actingAs($teacher->user)->get(route('teacher.sessions.attendance-report', [
        'lectureSession' => $session,
        'teacher_id' => 999999,
        'student_id' => 999999,
    ]));

    $response->assertOk()
        ->assertSee('Algorithms')
        ->assertDontSee('Networks');
});

test('report does not expose internal IDs or QR tokens', function () {
    [$teacher, $session] = createTeacherReportContext();
    $student = createTeacherReportStudent('Private', 'Student', 'STD00005');
    createTeacherReportLog($student, $session, AttendanceStatus::Present, '2026-08-20 09:15:00');

    $response = $this->actingAs($teacher->user)->get(route('teacher.sessions.attendance-report', $session));

    $response->assertOk()
        ->assertDontSee($student->qr_code_token)
        ->assertDontSee('student_id')
        ->assertDontSee('lecture_session_id');
});

test('attendance report is read only', function () {
    [$teacher, $session] = createTeacherReportContext();

    $response = $this->actingAs($teacher->user)->postJson(
        route('teacher.sessions.attendance-report', $session),
        ['status' => AttendanceStatus::Absent->value]
    );

    $response->assertStatus(405);
});
