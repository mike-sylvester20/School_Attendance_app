<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AnnouncementCategory;
use App\Enums\AttendanceStatus;
use App\Enums\NotificationType;
use App\Enums\SessionStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\AttendanceLog;
use App\Models\BroadcastAnnouncement;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\TeacherSubject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'first_name' => 'System',
            'last_name' => 'Administrator',
            'email' => 'admin@university.edu',
            'password' => Hash::make('password123'),
            'status' => UserStatus::Active->value,
        ]);

        $faculties = collect([
            ['name' => 'Computing', 'code' => 'COMP'],
            ['name' => 'Engineering', 'code' => 'ENG'],
        ])->map(fn (array $facultyData) => Faculty::factory()->create($facultyData));

        $courseCatalog = [
            'COMP' => [
                ['name' => 'Computer Science', 'code' => 'CS'],
                ['name' => 'Software Engineering', 'code' => 'SE'],
            ],
            'ENG' => [
                ['name' => 'Electrical Engineering', 'code' => 'EE'],
                ['name' => 'Mechanical Engineering', 'code' => 'ME'],
            ],
        ];

        $courses = collect();
        foreach ($faculties as $faculty) {
            foreach ($courseCatalog[$faculty->code] as $courseData) {
                $courses->push(Course::factory()->create([
                    'faculty_id' => $faculty->id,
                    'name' => $courseData['name'],
                    'code' => $courseData['code'],
                ]));
            }
        }

        $subjects = collect();
        foreach ($courses as $course) {
            foreach (['Introduction', 'Systems', 'Advanced Topics'] as $idx => $subjectName) {
                $subjects->push(Subject::factory()->create([
                    'course_id' => $course->id,
                    'name' => $subjectName.' '.$course->code,
                    'code' => strtoupper($course->code).($idx + 1),
                ]));
            }
        }

        $teachers = collect();
        foreach (range(1, 5) as $index) {
            $faculty = $faculties->random();
            $user = User::factory()->teacher()->create([
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'email' => 'teacher'.$index.'@university.edu',
                'password' => Hash::make('password123'),
            ]);

            $teacher = Teacher::factory()->create([
                'user_id' => $user->id,
                'faculty_id' => $faculty->id,
                'staff_number' => 'STF'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
            ]);

            $teachers->push($teacher);
        }

        $teacherSubjectMap = [];
        foreach ($teachers as $teacher) {
            $subjectSet = $subjects->filter(fn (Subject $subject) => $subject->course->faculty_id === $teacher->faculty_id)->shuffle()->take(3);
            foreach ($subjectSet as $subject) {
                TeacherSubject::query()->firstOrCreate([
                    'teacher_id' => $teacher->id,
                    'subject_id' => $subject->id,
                ]);
                $teacherSubjectMap[$teacher->id][] = $subject->id;
            }
        }

        $students = collect();
        foreach (range(1, 20) as $index) {
            $course = $courses->random();
            $user = User::factory()->student()->create([
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'email' => 'student'.$index.'@university.edu',
                'password' => Hash::make('password123'),
            ]);

            $student = Student::factory()->create([
                'user_id' => $user->id,
                'student_number' => 'STD'.str_pad((string) $index, 5, '0', STR_PAD_LEFT),
                'course_id' => $course->id,
            ]);

            $students->push($student);
        }

        foreach ($students as $student) {
            $courseSubjects = Subject::query()->where('course_id', $student->course_id)->pluck('id')->all();
            $student->subjects()->syncWithoutDetaching($courseSubjects);

            $sameFacultyCourseIds = Course::query()->where('faculty_id', $student->course->faculty_id)->whereKeyNot($student->course_id)->pluck('id');
            $electiveSubjects = Subject::query()->whereIn('course_id', $sameFacultyCourseIds)->inRandomOrder()->limit(rand(0, 2))->pluck('id')->all();
            $student->subjects()->syncWithoutDetaching($electiveSubjects);
        }

        foreach ($subjects as $subject) {
            $assignedTeachers = $subject->teachers()->get();
            if ($assignedTeachers->isNotEmpty()) {
                $teacher = $assignedTeachers->random();
            } else {
                $teacher = $teachers->random();
                TeacherSubject::query()->firstOrCreate([
                    'teacher_id' => $teacher->id,
                    'subject_id' => $subject->id,
                ]);
            }

            $pastSession = LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'venue' => fake()->randomElement(['Room A-101', 'Lab 2', 'Lecture Hall 3', 'Engineering Block B']),
                'scheduled_at' => now()->subDays(rand(7, 30)),
                'verification_status' => VerificationStatus::Verified->value,
                'session_status' => SessionStatus::Completed->value,
                'verified_at' => now()->subDays(rand(3, 20)),
                'scanning_started_at' => now()->subDays(rand(10, 25)),
                'scanning_ended_at' => now()->subDays(rand(8, 20)),
            ]);

            $attendees = $subject->students()->get();
            foreach ($attendees as $student) {
                $attendance = AttendanceLog::query()->firstOrCreate(
                    [
                        'lecture_session_id' => $pastSession->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'status' => fake()->randomElement([
                            AttendanceStatus::Present->value,
                            AttendanceStatus::Present->value,
                            AttendanceStatus::Absent->value,
                        ]),
                        'scanned_at' => now()->subDays(rand(3, 25)),
                    ]
                );

                if (fake()->boolean(25)) {
                    $attendance->correct($teacher->user, AttendanceStatus::cases()[2]->value, 'Seeded demo correction.');
                }
            }

            $futureSession = LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'venue' => fake()->randomElement(['Room A-102', 'Lab 1', 'Lecture Hall 4', 'Engineering Block A']),
                'scheduled_at' => now()->addDays(rand(2, 12)),
                'verification_status' => VerificationStatus::Pending->value,
                'session_status' => SessionStatus::Scheduled->value,
                'verified_at' => null,
                'scanning_started_at' => null,
                'scanning_ended_at' => null,
            ]);

            BroadcastAnnouncement::factory()->create([
                'teacher_id' => $teacher->id,
                'subject_id' => $subject->id,
                'lecture_session_id' => $futureSession->id,
                'title' => 'Upcoming session for '.$subject->name,
                'category' => AnnouncementCategory::SessionUpdate->value,
                'content' => 'Please review the lecture notes before the scheduled session on '.$futureSession->scheduled_at->format('F j, Y g:i A').'.',
            ]);
        }

        foreach ($teachers as $teacher) {
            SystemNotification::factory()->create([
                'user_id' => $teacher->user_id,
                'sender_id' => $admin->id,
                'title' => 'Welcome to the attendance system',
                'message' => 'Your faculty dashboard has been prepared for the new semester.',
                'type' => NotificationType::AccountNotice->value,
                'is_read' => false,
            ]);
        }

        foreach ($students as $student) {
            SystemNotification::factory()->create([
                'user_id' => $student->user_id,
                'sender_id' => $admin->id,
                'title' => 'Attendance reminder',
                'message' => 'Please make sure to scan your QR code for each lecture session.',
                'type' => NotificationType::AttendanceWarning->value,
                'is_read' => fake()->boolean(70),
            ]);
        }
    }
}
