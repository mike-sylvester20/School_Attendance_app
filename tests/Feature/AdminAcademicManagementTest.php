<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\Teacher;
use App\Models\TeacherSubject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

// ============================================
// Faculty Tests
// ============================================

test('admin can view all faculties', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $faculties = Faculty::factory(3)->create();

    $response = $this->actingAs($admin)->get('/admin/faculties');

    $response->assertOk();
    $response->assertViewHas('faculties', $faculties);
});

test('admin can create faculty', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($admin)->post('/admin/faculties', [
        'name' => 'Engineering',
        'code' => 'ENG',
    ]);

    $response->assertRedirect('/admin/faculties');
    $this->assertDatabaseHas('faculties', [
        'name' => 'Engineering',
        'code' => 'ENG',
    ]);
});

test('admin cannot create faculty with duplicate code', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    Faculty::create(['name' => 'Eng', 'code' => 'ENG']);

    $response = $this->actingAs($admin)->post('/admin/faculties', [
        'name' => 'Engineering',
        'code' => 'ENG',
    ]);

    $response->assertSessionHasErrors('code');
});

test('admin can update faculty', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $faculty = Faculty::factory()->create(['code' => 'ENG']);

    $response = $this->actingAs($admin)->put("/admin/faculties/{$faculty->id}", [
        'name' => 'Updated Faculty',
        'code' => 'ENG2',
    ]);

    $response->assertRedirect('/admin/faculties');
    $this->assertDatabaseHas('faculties', [
        'id' => $faculty->id,
        'name' => 'Updated Faculty',
        'code' => 'ENG2',
    ]);
});

test('admin can delete faculty', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $faculty = Faculty::factory()->create();

    $response = $this->actingAs($admin)->delete("/admin/faculties/{$faculty->id}");

    $response->assertRedirect('/admin/faculties');
    $this->assertDatabaseMissing('faculties', ['id' => $faculty->id]);
});

test('admin cannot delete a faculty with linked courses', function () {
    $admin = User::factory()->admin()->create();
    $faculty = Faculty::factory()->create();
    Course::factory()->create(['faculty_id' => $faculty->id]);

    $response = $this->actingAs($admin)->delete("/admin/faculties/{$faculty->id}");

    $response->assertRedirect('/admin/faculties')
        ->assertSessionHas('warning', 'Cannot delete this faculty because it still has 1 linked courses. Reassign or delete those records first.');
    $this->assertDatabaseHas('faculties', ['id' => $faculty->id]);
});

test('non-admin cannot access faculty management', function () {
    $teacher = User::factory()->create([
        'role' => UserRole::Teacher->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($teacher)->get('/admin/faculties');

    $response->assertForbidden();
});

// ============================================
// Course Tests
// ============================================

test('admin can view all courses', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $courses = Course::factory(3)->create();

    $response = $this->actingAs($admin)->get('/admin/courses');

    $response->assertOk();
    $response->assertViewHas('courses');
});

test('admin can create course under faculty', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $faculty = Faculty::factory()->create();

    $response = $this->actingAs($admin)->post('/admin/courses', [
        'faculty_id' => $faculty->id,
        'name' => 'CS101',
        'code' => 'CS',
    ]);

    $response->assertRedirect('/admin/courses');
    $this->assertDatabaseHas('courses', [
        'faculty_id' => $faculty->id,
        'name' => 'CS101',
        'code' => 'CS',
    ]);
});

test('admin cannot create course under non-existent faculty', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($admin)->post('/admin/courses', [
        'faculty_id' => 9999,
        'name' => 'CS101',
        'code' => 'CS',
    ]);

    $response->assertSessionHasErrors('faculty_id');
});

test('admin cannot create course with duplicate code', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $faculty = Faculty::factory()->create();
    Course::create(['faculty_id' => $faculty->id, 'name' => 'C1', 'code' => 'CS']);

    $response = $this->actingAs($admin)->post('/admin/courses', [
        'faculty_id' => $faculty->id,
        'name' => 'CS101',
        'code' => 'CS',
    ]);

    $response->assertSessionHasErrors('code');
});

test('admin cannot delete a course with linked subjects or students', function () {
    $admin = User::factory()->admin()->create();
    $course = Course::factory()->create();
    Subject::factory()->create(['course_id' => $course->id]);
    Student::factory()->create(['course_id' => $course->id]);

    $response = $this->actingAs($admin)->delete("/admin/courses/{$course->id}");

    $response->assertRedirect('/admin/courses')
        ->assertSessionHas('warning', 'Cannot delete this course because it still has 1 linked subjects and 1 linked students. Reassign or delete those records first.');
    $this->assertDatabaseHas('courses', ['id' => $course->id]);
});

// ============================================
// Subject Tests
// ============================================

test('admin can view all subjects', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $subjects = Subject::factory(3)->create();

    $response = $this->actingAs($admin)->get('/admin/subjects');

    $response->assertOk();
    $response->assertViewHas('subjects');
});

test('admin can create subject under course', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $course = Course::factory()->create();

    $response = $this->actingAs($admin)->post('/admin/subjects', [
        'course_id' => $course->id,
        'name' => 'Programming',
        'code' => 'CS101',
    ]);

    $response->assertRedirect('/admin/subjects');
    $this->assertDatabaseHas('subjects', [
        'course_id' => $course->id,
        'name' => 'Programming',
        'code' => 'CS101',
    ]);
});

test('admin cannot create subject with duplicate code', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $course = Course::factory()->create();
    Subject::create(['course_id' => $course->id, 'name' => 'S1', 'code' => 'CS101']);

    $response = $this->actingAs($admin)->post('/admin/subjects', [
        'course_id' => $course->id,
        'name' => 'Programming',
        'code' => 'CS101',
    ]);

    $response->assertSessionHasErrors('code');
});

test('admin cannot delete a subject with linked sessions, assignments, or enrollments', function () {
    $admin = User::factory()->admin()->create();
    $subject = Subject::factory()->create();
    TeacherSubject::factory()->create(['subject_id' => $subject->id]);
    SubjectEnrollment::factory()->create(['subject_id' => $subject->id]);
    LectureSession::factory()->create(['subject_id' => $subject->id]);

    $response = $this->actingAs($admin)->delete("/admin/subjects/{$subject->id}");

    $response->assertRedirect('/admin/subjects')
        ->assertSessionHas('warning', 'Cannot delete this subject because it still has 1 linked lecture sessions and 1 linked teacher assignments and 1 linked student enrollments. Reassign or delete those records first.');
    $this->assertDatabaseHas('subjects', ['id' => $subject->id]);
});

// ============================================
// Teacher-Subject Assignment Tests
// ============================================

test('admin can assign a teacher to multiple subjects', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $teacher = Teacher::factory()->create();
    $subjects = Subject::factory(3)->create();

    $response = $this->actingAs($admin)->post('/admin/teacher-subjects', [
        'teacher_id' => $teacher->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ]);

    $response->assertRedirect('/admin/teacher-subjects')
        ->assertSessionHas('success', 'Assigned to 3 subjects.');
    expect(TeacherSubject::where('teacher_id', $teacher->id)->count())->toBe(3)
        ->and($teacher->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectAssigned->value)->count())->toBe(1)
        ->and($teacher->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectAssigned->value)->first()->message)->toBe('You were assigned to the following subjects: '.$subjects->sortBy('name')->pluck('name')->implode(', ').'.');
});

test('admin does not notify for duplicate subjects during bulk teacher assignment', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $teacher = Teacher::factory()->create();
    $subjects = Subject::factory(2)->create();

    TeacherSubject::create(['teacher_id' => $teacher->id, 'subject_id' => $subjects[0]->id]);

    $response = $this->actingAs($admin)->post('/admin/teacher-subjects', [
        'teacher_id' => $teacher->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ]);

    $response->assertRedirect('/admin/teacher-subjects')
        ->assertSessionHas('success', 'Assigned to 1 subjects. Already assigned to 1 (skipped): '.$subjects[0]->name.'.');
    expect(TeacherSubject::where('teacher_id', $teacher->id)->count())->toBe(2)
        ->and($teacher->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectAssigned->value)->count())->toBe(1)
        ->and($teacher->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectAssigned->value)->first()->message)->toBe('You were assigned to the following subjects: '.$subjects[1]->name.'.');
});

test('admin skips already assigned subjects during bulk teacher assignment', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $teacher = Teacher::factory()->create();
    $subjects = Subject::factory(2)->create();

    TeacherSubject::create(['teacher_id' => $teacher->id, 'subject_id' => $subjects[0]->id]);

    $response = $this->actingAs($admin)->post('/admin/teacher-subjects', [
        'teacher_id' => $teacher->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ]);

    $response->assertRedirect('/admin/teacher-subjects')
        ->assertSessionHas('success', 'Assigned to 1 subjects. Already assigned to 1 (skipped): '.$subjects[0]->name.'.');
    expect(TeacherSubject::where('teacher_id', $teacher->id)->count())->toBe(2);
});

test('admin must select at least one subject for teacher assignment', function () {
    $admin = User::factory()->admin()->create();
    $teacher = Teacher::factory()->create();

    $this->actingAs($admin)->post('/admin/teacher-subjects', [
        'teacher_id' => $teacher->id,
        'subject_ids' => [],
    ])->assertSessionHasErrors('subject_ids');
});

test('admin can view teacher-subject assignments', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $assignment = TeacherSubject::factory()->create();

    $response = $this->actingAs($admin)->get('/admin/teacher-subjects');

    $response->assertOk();
    $response->assertViewHas('assignments');
});

test('admin can remove teacher-subject assignment', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $assignment = TeacherSubject::factory()->create();

    $response = $this->actingAs($admin)->delete("/admin/teacher-subjects/{$assignment->id}");

    $response->assertRedirect('/admin/teacher-subjects');
    $this->assertDatabaseMissing('teacher_subjects', ['id' => $assignment->id]);
});

// ============================================
// Student Enrollment Tests
// ============================================

test('admin can enroll a student in multiple subjects', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $student = Student::factory()->create();
    $subjects = Subject::factory(3)->create();

    $response = $this->actingAs($admin)->post('/admin/enrollments', [
        'student_id' => $student->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ]);

    $response->assertRedirect('/admin/enrollments')
        ->assertSessionHas('success', 'Enrolled in 3 subjects.');
    expect(SubjectEnrollment::where('student_id', $student->id)->count())->toBe(3)
        ->and($student->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectEnrolled->value)->count())->toBe(1)
        ->and($student->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectEnrolled->value)->first()->message)->toBe('You were enrolled in the following subjects: '.$subjects->sortBy('name')->pluck('name')->implode(', ').'.');
});

test('admin does not notify for duplicate subjects during bulk enrollment', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $student = Student::factory()->create();
    $subjects = Subject::factory(2)->create();

    SubjectEnrollment::create(['student_id' => $student->id, 'subject_id' => $subjects[0]->id]);

    $response = $this->actingAs($admin)->post('/admin/enrollments', [
        'student_id' => $student->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ]);

    $response->assertRedirect('/admin/enrollments')
        ->assertSessionHas('success', 'Enrolled in 1 subjects. Already enrolled in 1 (skipped): '.$subjects[0]->name.'.');
    expect(SubjectEnrollment::where('student_id', $student->id)->count())->toBe(2)
        ->and($student->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectEnrolled->value)->count())->toBe(1)
        ->and($student->user->receivedNotifications()->where('type', \App\Enums\NotificationType::SubjectEnrolled->value)->first()->message)->toBe('You were enrolled in the following subjects: '.$subjects[1]->name.'.');
});

test('admin skips already enrolled subjects during bulk enrollment', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $student = Student::factory()->create();
    $subjects = Subject::factory(2)->create();

    SubjectEnrollment::create(['student_id' => $student->id, 'subject_id' => $subjects[0]->id]);

    $response = $this->actingAs($admin)->post('/admin/enrollments', [
        'student_id' => $student->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ]);

    $response->assertRedirect('/admin/enrollments')
        ->assertSessionHas('success', 'Enrolled in 1 subjects. Already enrolled in 1 (skipped): '.$subjects[0]->name.'.');
    expect(SubjectEnrollment::where('student_id', $student->id)->count())->toBe(2);
});

test('admin must select at least one subject for enrollment', function () {
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();

    $this->actingAs($admin)->post('/admin/enrollments', [
        'student_id' => $student->id,
        'subject_ids' => [],
    ])->assertSessionHasErrors('subject_ids');
});

test('admin can view student enrollments', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $enrollment = SubjectEnrollment::factory()->create();

    $response = $this->actingAs($admin)->get('/admin/enrollments');

    $response->assertOk();
    $response->assertViewHas('enrollments');
});

test('admin can remove student enrollment', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $enrollment = SubjectEnrollment::factory()->create();

    $response = $this->actingAs($admin)->delete("/admin/enrollments/{$enrollment->id}");

    $response->assertRedirect('/admin/enrollments');
    $this->assertDatabaseMissing('subject_enrollments', ['id' => $enrollment->id]);
});

// ============================================
// Authorization Tests
// ============================================

test('student cannot access faculty management', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($student)->get('/admin/faculties');

    $response->assertForbidden();
});

test('teacher cannot access subject management', function () {
    $teacher = User::factory()->create([
        'role' => UserRole::Teacher->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($teacher)->get('/admin/subjects');

    $response->assertForbidden();
});
