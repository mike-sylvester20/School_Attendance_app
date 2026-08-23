<?php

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
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

// Ensure prerequisite records exist before each test
beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

// Helper function to create a teacher user with necessary relations
function createTeacherUser(): User
{
    // Ensure Faculty with id=1 exists (required by factories)
    $faculty = Faculty::find(1) ?? Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    
    // Ensure Course with id=1 exists (required by SubjectFactory and StudentFactory)
    $course = Course::find(1) ?? Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
    
    $user = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    Teacher::factory()->create(['user_id' => $user->id, 'faculty_id' => $faculty->id]);
    return $user;
}

// Helper function to create a student user with necessary relations
function createStudentUser(): User
{
    // Ensure Faculty with id=1 exists (required by factories)
    $faculty = Faculty::find(1) ?? Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    
    // Ensure Course with id=1 exists (required by SubjectFactory and StudentFactory)
    $course = Course::find(1) ?? Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
    
    $user = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    Student::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
    return $user;
}

// ============================================
// MIDDLEWARE TESTS - Role-based route access
// ============================================

describe('Role Middleware', function () {
    test('admin can access admin routes', function () {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/dashboard');

        $response->assertOk();
    });

    test('teacher cannot access admin routes', function () {
        $teacher = createTeacherUser();

        $response = $this->actingAs($teacher)
            ->get('/admin/dashboard');

        $response->assertForbidden();
    });

    test('student cannot access admin routes', function () {
        $student = createStudentUser();

        $response = $this->actingAs($student)
            ->get('/admin/dashboard');

        $response->assertForbidden();
    });

    test('teacher can access teacher routes', function () {
        $teacher = createTeacherUser();

        $response = $this->actingAs($teacher)
            ->get('/teacher/dashboard');

        $response->assertOk();
    });

    test('admin cannot access teacher routes', function () {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);

        $response = $this->actingAs($admin)
            ->get('/teacher/dashboard');

        $response->assertForbidden();
    });

    test('student cannot access teacher routes', function () {
        $student = createStudentUser();

        $response = $this->actingAs($student)
            ->get('/teacher/dashboard');

        $response->assertForbidden();
    });

    test('student can access student routes', function () {
        $student = createStudentUser();

        $response = $this->actingAs($student)
            ->get('/student/dashboard');

        $response->assertOk();
    });

    test('admin cannot access student routes', function () {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);

        $response = $this->actingAs($admin)
            ->get('/student/dashboard');

        $response->assertForbidden();
    });

    test('teacher cannot access student routes', function () {
        $teacher = createTeacherUser();

        $response = $this->actingAs($teacher)
            ->get('/student/dashboard');

        $response->assertForbidden();
    });

    test('inactive user cannot access protected routes regardless of role', function () {
        $user = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Inactive,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin/dashboard');

        $response->assertRedirect('/login');
    });

    test('unauthenticated user cannot access protected routes', function () {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    });
});

// ============================================
// SUBJECT POLICY TESTS
// ============================================

describe('Subject Policy', function () {
    test('teacher can view subject assigned to them', function () {
        $teacher = createTeacherUser();
        $subject = Subject::factory()->create();
        $teacher->teacher->subjects()->attach($subject);

        $this->assertTrue($teacher->can('view', $subject));
    });

    test('teacher cannot view subject not assigned to them', function () {
        $teacher = createTeacherUser();
        $subject = Subject::factory()->create();

        $this->assertFalse($teacher->can('view', $subject));
    });

    test('student can view subject they are enrolled in', function () {
        $student = createStudentUser();
        $subject = Subject::factory()->create();
        $student->student->subjects()->attach($subject);

        $this->assertTrue($student->can('view', $subject));
    });

    test('student cannot view subject they are not enrolled in', function () {
        $student = createStudentUser();
        $subject = Subject::factory()->create();

        $this->assertFalse($student->can('view', $subject));
    });

    test('admin can view any subject', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $subject = Subject::factory()->create();

        $this->assertTrue($admin->can('view', $subject));
    });

    test('only admin can create subjects', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $teacher = createTeacherUser();
        $student = createStudentUser();

        $this->assertTrue($admin->can('create', Subject::class));
        $this->assertFalse($teacher->can('create', Subject::class));
        $this->assertFalse($student->can('create', Subject::class));
    });

    test('only admin can update subjects', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $subject = Subject::factory()->create();

        $this->assertTrue($admin->can('update', $subject));
    });

    test('only admin can delete subjects', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $subject = Subject::factory()->create();

        $this->assertTrue($admin->can('delete', $subject));
    });
});

// ============================================
// LECTURE SESSION POLICY TESTS
// ============================================

describe('LectureSession Policy', function () {
    test('teacher can view their own lecture session', function () {
        $teacher = createTeacherUser();
        $subject = Subject::factory()->create();
        $teacher->teacher->subjects()->attach($subject);

        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $this->assertTrue($teacher->can('view', $session));
    });

    test('teacher cannot view another teacher\'s lecture session', function () {
        $teacher1 = createTeacherUser();
        $teacher2 = createTeacherUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher2->teacher->id,
        ]);

        $this->assertFalse($teacher1->can('view', $session));
    });

    test('student can view lecture session for enrolled subject', function () {
        $student = createStudentUser();
        $teacher = createTeacherUser();

        $subject = Subject::factory()->create();
        $student->student->subjects()->attach($subject);

        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $this->assertTrue($student->can('view', $session));
    });

    test('student cannot view lecture session for non-enrolled subject', function () {
        $student = createStudentUser();
        $teacher = createTeacherUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $this->assertFalse($student->can('view', $session));
    });

    test('admin can view any lecture session', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $teacher = createTeacherUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $this->assertTrue($admin->can('view', $session));
    });

    test('teacher can start scanning for their own session', function () {
        $teacher = createTeacherUser();
        $subject = Subject::factory()->create();
        $teacher->teacher->subjects()->attach($subject);

        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $this->assertTrue($teacher->can('startScanning', $session));
    });

    test('teacher cannot start scanning for another teacher\'s session', function () {
        $teacher1 = createTeacherUser();
        $teacher2 = createTeacherUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher2->teacher->id,
        ]);

        $this->assertFalse($teacher1->can('startScanning', $session));
    });

    test('student cannot start scanning', function () {
        $student = createStudentUser();
        $teacher = createTeacherUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $this->assertFalse($student->can('startScanning', $session));
    });
});

// ============================================
// ATTENDANCE LOG POLICY TESTS
// ============================================

describe('AttendanceLog Policy', function () {
    test('student can view their own attendance', function () {
        $student = createStudentUser();
        $teacher = createTeacherUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $log = AttendanceLog::factory()->create([
            'student_id' => $student->student->id,
            'lecture_session_id' => $session->id,
        ]);

        $this->assertTrue($student->can('view', $log));
    });

    test('student cannot view another student\'s attendance', function () {
        $student1 = createStudentUser();
        $student2 = createStudentUser();
        $teacher = createTeacherUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $log = AttendanceLog::factory()->create([
            'student_id' => $student2->student->id,
            'lecture_session_id' => $session->id,
        ]);

        $this->assertFalse($student1->can('view', $log));
    });

    test('teacher can view attendance for their session', function () {
        $teacher = createTeacherUser();
        $student = createStudentUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $log = AttendanceLog::factory()->create([
            'student_id' => $student->student->id,
            'lecture_session_id' => $session->id,
        ]);

        $this->assertTrue($teacher->can('view', $log));
    });

    test('teacher cannot view attendance for another teacher\'s session', function () {
        $teacher1 = createTeacherUser();
        $teacher2 = createTeacherUser();
        $student = createStudentUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher2->teacher->id,
        ]);

        $log = AttendanceLog::factory()->create([
            'student_id' => $student->student->id,
            'lecture_session_id' => $session->id,
        ]);

        $this->assertFalse($teacher1->can('view', $log));
    });

    test('admin can view all attendance records', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $teacher = createTeacherUser();
        $student = createStudentUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $log = AttendanceLog::factory()->create([
            'student_id' => $student->student->id,
            'lecture_session_id' => $session->id,
        ]);

        $this->assertTrue($admin->can('view', $log));
    });

    test('teacher can view student attendance if student in their subject', function () {
        $teacher = createTeacherUser();
        $student = createStudentUser();

        $subject = Subject::factory()->create();
        $teacher->teacher->subjects()->attach($subject->id);
        $student->student->subjects()->attach($subject->id);

        $this->assertTrue($teacher->can('viewStudentAttendance', $student->student));
    });

    test('teacher cannot view student attendance if student not in their subject', function () {
        $teacher = createTeacherUser();
        $student = createStudentUser();

        $this->assertFalse($teacher->can('viewStudentAttendance', $student->student));
    });

    test('student can view their own attendance via viewStudentAttendance policy', function () {
        $student1 = createStudentUser();

        $this->assertTrue($student1->can('viewStudentAttendance', $student1->student));
    });

    test('student cannot view another student\'s attendance via viewStudentAttendance policy', function () {
        $student1 = createStudentUser();
        $student2 = createStudentUser();

        $this->assertFalse($student1->can('viewStudentAttendance', $student2->student));
    });

    test('only teacher and admin can update attendance records', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $teacher = createTeacherUser();
        $student = createStudentUser();

        $subject = Subject::factory()->create();
        $session = LectureSession::factory()->create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->teacher->id,
        ]);

        $log = AttendanceLog::factory()->create([
            'student_id' => $student->student->id,
            'lecture_session_id' => $session->id,
        ]);

        $this->assertTrue($admin->can('update', $log));
        $this->assertTrue($teacher->can('update', $log));
        $this->assertFalse($student->can('update', $log));
    });
});

// ============================================
// STUDENT POLICY TESTS
// ============================================

describe('Student Policy', function () {
    test('student can view their own profile', function () {
        $student = createStudentUser();

        $this->assertTrue($student->can('view', $student->student));
    });

    test('student cannot view another student\'s profile', function () {
        $student1 = createStudentUser();
        $student2 = createStudentUser();

        $this->assertFalse($student1->can('view', $student2->student));
    });

    test('admin can view any student profile', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = createStudentUser();

        $this->assertTrue($admin->can('view', $student->student));
    });
});

// ============================================
// TEACHER POLICY TESTS
// ============================================

describe('Teacher Policy', function () {
    test('teacher can view their own profile', function () {
        $teacher = createTeacherUser();

        $this->assertTrue($teacher->can('view', $teacher->teacher));
    });

    test('teacher cannot view another teacher\'s profile', function () {
        $teacher1 = createTeacherUser();
        $teacher2 = createTeacherUser();

        $this->assertFalse($teacher1->can('view', $teacher2->teacher));
    });

    test('admin can view any teacher profile', function () {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $teacher = createTeacherUser();

        $this->assertTrue($admin->can('view', $teacher->teacher));
    });
});
