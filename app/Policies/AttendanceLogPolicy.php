<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Student;
use App\Models\User;

class AttendanceLogPolicy
{
    /**
     * Determine if a user can view an attendance log.
     * - Admin: can view any attendance
     * - Teacher: can view attendance for their sessions
     * - Student: can view only their own attendance
     */
    public function view(User $user, AttendanceLog $log): bool
    {
        // Admin can view any attendance log
        if ($user->role === UserRole::Admin) {
            return true;
        }

        // Teacher can view attendance for their sessions
        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $log->lectureSession->teacher_id === $teacher->id;
        }

        // Student can only view their own attendance
        if ($user->role === UserRole::Student) {
            $student = $user->student;
            if (! $student) {
                return false;
            }

            return $log->student_id === $student->id;
        }

        return false;
    }

    /**
     * Determine if a user can view a student's attendance records.
     * - Admin: can view any student's attendance
     * - Teacher: can view attendance for students in their subjects
     * - Student: can only view their own attendance
     */
    public function viewStudentAttendance(User $user, Student $student): bool
    {
        // Admin can view any student's attendance
        if ($user->role === UserRole::Admin) {
            return true;
        }

        // Teacher can view attendance for students in their subjects
        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            // Get all subject IDs the teacher is assigned to
            $teacherSubjects = $teacher->subjects()->pluck('subjects.id')->toArray();
            
            // Check if student is enrolled in any of those subjects
            $studentSubjects = $student->subjects()->pluck('subjects.id')->toArray();
            
            return count(array_intersect($teacherSubjects, $studentSubjects)) > 0;
        }

        // Student can only view their own attendance
        if ($user->role === UserRole::Student) {
            $authenticatedStudent = $user->student;
            if (! $authenticatedStudent) {
                return false;
            }

            return $authenticatedStudent->id === $student->id;
        }

        return false;
    }

    /**
     * Determine if a user can update an attendance record.
     * Only teachers (for their sessions) and admins can update attendance.
     */
    public function update(User $user, AttendanceLog $log): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return $log->lectureSession->teacher_id === $teacher->id;
        }

        // Students cannot update attendance records
        return false;
    }
}
