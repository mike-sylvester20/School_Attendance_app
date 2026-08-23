<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /**
     * Determine if a user can view a student's profile.
     * Admins can view any, students can only view their own.
     */
    public function view(User $user, Student $student): bool
    {
        // Admin can view any student
        if ($user->role === UserRole::Admin) {
            return true;
        }

        // Student can only view their own profile
        if ($user->role === UserRole::Student) {
            return $user->student?->id === $student->id;
        }

        // Teachers cannot view individual student profiles at this level
        return false;
    }

    /**
     * Determine if a user can update a student's profile.
     */
    public function update(User $user, Student $student): bool
    {
        // Only admins or the student themselves can update
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Student) {
            return $user->student?->id === $student->id;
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
}
