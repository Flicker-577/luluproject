<?php

namespace Database\Seeders;

use App\Models\AcademicGroup;
use App\Models\AcademicResource;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Models\GroupMessage;
use App\Models\Notification;
use App\Models\User;
use App\Services\GroupAccess;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        AcademicResource::query()->whereNull('url')->delete();

        $courses = [
            ['code' => 'BCS', 'name' => 'Computer Science', 'department' => 'School of Computing', 'level' => 'Bachelor'],
            ['code' => 'BIT', 'name' => 'Information Technology', 'department' => 'School of Computing', 'level' => 'Diploma'],
            ['code' => 'BSE', 'name' => 'Software Engineering', 'department' => 'School of Computing', 'level' => 'Bachelor'],
            ['code' => 'BDS', 'name' => 'Data Science', 'department' => 'School of Computing', 'level' => 'Masters'],
        ];

        foreach ($courses as $course) {
            Course::query()->updateOrCreate(
                ['code' => $course['code']],
                [...$course, 'is_active' => true],
            );
        }

        $courseStudentNames = [
            'Computer Science' => [
                ['Amina Yusuf', 'amina@student.edu', 'BCS-001', 'Year 1'],
                ['Samuel Njoroge', 'samuel.bcs@student.edu', 'BCS-002', 'Year 1'],
                ['Faith Kamau', 'faith.bcs@student.edu', 'BCS-003', 'Year 2'],
                ['Peter Ochieng', 'peter.bcs@student.edu', 'BCS-004', 'Year 2'],
                ['Zainab Ali', 'zainab.bcs@student.edu', 'BCS-005', 'Year 3'],
            ],
            'Information Technology' => [
                ['Brian Otieno', 'brian@student.edu', 'BIT-001', 'Year 1'],
                ['Diana Wambui', 'diana.bit@student.edu', 'BIT-002', 'Year 2'],
                ['James Kiprop', 'james.bit@student.edu', 'BIT-003', 'Year 3'],
                ['Mercy Akinyi', 'mercy.bit@student.edu', 'BIT-004', 'Year 3'],
                ['Oscar Mutua', 'oscar.bit@student.edu', 'BIT-005', 'Year 4'],
            ],
            'Software Engineering' => [
                ['Kevin Mwangi', 'kevin@student.edu', 'BSE-001', 'Year 1'],
                ['Hannah Chebet', 'hannah.bse@student.edu', 'BSE-002', 'Year 1'],
                ['Ian Odhiambo', 'ian.bse@student.edu', 'BSE-003', 'Year 2'],
                ['Joy Wanjiru', 'joy.bse@student.edu', 'BSE-004', 'Year 3'],
                ['Leo Barasa', 'leo.bse@student.edu', 'BSE-005', 'Year 4'],
            ],
            'Data Science' => [
                ['Linet Achieng', 'linet@student.edu', 'BDS-001', 'Year 1'],
                ['Mark Tanui', 'mark.bds@student.edu', 'BDS-002', 'Year 2'],
                ['Nora Patel', 'nora.bds@student.edu', 'BDS-003', 'Year 2'],
                ['Owen Kibet', 'owen.bds@student.edu', 'BDS-004', 'Year 3'],
                ['Pauline Ngugi', 'pauline.bds@student.edu', 'BDS-005', 'Year 4'],
            ],
        ];

        $users = [
            ['name' => 'Richard Jumbe', 'email' => 'jumbe@admin.com', 'reg_number' => 'ADM-001', 'course' => 'Computer Science', 'year' => 'Year 1', 'class_group' => 'BCS-GROUP', 'role' => 'Admin', 'access_status' => 'Active', 'avatar' => 'RJ'],
        ];

        foreach ($courseStudentNames as $courseName => $students) {
            $course = Course::query()->where('name', $courseName)->first();
            $code = $course?->code ?? 'GEN';

            foreach ($students as [$name, $email, $reg, $year]) {
                $parts = explode(' ', $name);
                $avatar = strtoupper(substr($parts[0], 0, 1).substr(end($parts), 0, 1));

                $users[] = [
                    'name' => $name,
                    'email' => $email,
                    'reg_number' => $reg,
                    'course' => $courseName,
                    'year' => $year,
                    'class_group' => "{$code}-GROUP",
                    'role' => 'Student',
                    'access_status' => 'Active',
                    'avatar' => $avatar,
                ];
            }
        }

        foreach ($users as $user) {
            $course = Course::query()->where('name', $user['course'])->first();

            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [...$user, 'course_id' => $course?->id, 'password' => Hash::make('password')],
            );
        }

        foreach (Course::query()->get() as $course) {
            $group = AcademicGroup::query()->updateOrCreate(
                ['course_id' => $course->id],
                [
                    'name' => "{$course->name} Academic Group",
                    'code' => "{$course->code}-GROUP",
                    'description' => "Auto-created academic group for {$course->name}.",
                    'study_year' => null,
                    'type' => 'class',
                    'joined' => true,
                    'accent' => 'primary',
                ],
            );

            $studentIds = User::query()
                ->where('role', 'Student')
                ->where('course_id', $course->id)
                ->pluck('id');

            $group->members()->sync($studentIds);
        }

        $bcs = AcademicGroup::query()->where('code', 'BCS-GROUP')->first();
        $admin = User::query()->where('email', 'jumbe@admin.com')->first();
        $amina = User::query()->where('email', 'amina@student.edu')->first();

        if ($bcs && $admin) {
            $post = DiscussionPost::query()->updateOrCreate(
                ['academic_group_id' => $bcs->id, 'title' => 'How should we structure the algorithms revision sheet?'],
                [
                    'user_id' => $admin->id,
                    'body' => 'I suggest sections for complexity, sorting, graphs, and dynamic programming.',
                ],
            );

            if ($amina) {
                DiscussionComment::query()->updateOrCreate(
                    ['discussion_post_id' => $post->id, 'user_id' => $amina->id, 'body' => 'I can handle graphs and BFS/DFS examples.'],
                    [],
                );
            }
        }

        foreach (AcademicGroup::query()->classGroups()->with('course')->get() as $group) {
            $courseStudents = User::query()
                ->where('role', 'Student')
                ->where('course_id', $group->course_id)
                ->orderBy('id')
                ->get();

            if ($courseStudents->isEmpty()) {
                continue;
            }

            $first = $courseStudents->first();
            $second = $courseStudents->skip(1)->first() ?? $first;

            GroupMessage::query()->updateOrCreate(
                [
                    'academic_group_id' => $group->id,
                    'user_id' => $first->id,
                    'body' => "Welcome to {$group->name}. Share notes and resources here.",
                ],
                [],
            );

            GroupMessage::query()->updateOrCreate(
                [
                    'academic_group_id' => $group->id,
                    'user_id' => $second->id,
                    'body' => 'Thanks. Upload study materials using the attach button in chat.',
                ],
                [],
            );
        }

        $classGroups = AcademicGroup::query()->classGroups()->with('course')->get();
        $allStudents = User::query()->where('role', 'Student')->orderBy('id')->get();

        if ($admin && $classGroups->isNotEmpty() && $allStudents->isNotEmpty()) {
            $community = AcademicGroup::query()->updateOrCreate(
                ['code' => 'COMM-ALL'],
                [
                    'course_id' => null,
                    'created_by' => $admin->id,
                    'name' => 'School of Computing Community',
                    'description' => 'Cross-course community for all computing students to collaborate.',
                    'study_year' => null,
                    'type' => 'community',
                    'joined' => true,
                    'accent' => 'secondary',
                ],
            );

            $community->linkedClassGroups()->sync($classGroups->pluck('id'));

            foreach ($classGroups as $classGroup) {
                GroupAccess::syncCommunityMembersFromClassGroup($community, $classGroup);
            }

            $welcomeStudent = $allStudents->first();
            $secondStudent = $allStudents->skip(1)->first() ?? $welcomeStudent;
            $thirdStudent = $allStudents->skip(2)->first() ?? $welcomeStudent;

            GroupMessage::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'user_id' => $admin->id,
                    'body' => 'Welcome to the School of Computing Community. BCS, BIT, BSE, and BDS students can chat and share resources here.',
                ],
                [],
            );

            GroupMessage::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'user_id' => $welcomeStudent->id,
                    'body' => 'Great to have one place to meet students from other courses.',
                ],
                [],
            );

            GroupMessage::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'user_id' => $secondStudent->id,
                    'body' => 'I will share my revision notes after the next lab session.',
                ],
                [],
            );

            $replyMessage = GroupMessage::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'user_id' => $thirdStudent->id,
                    'body' => 'Please also post any internship opportunities you hear about.',
                ],
                [],
            );

            GroupMessage::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'user_id' => $welcomeStudent->id,
                    'body' => 'Will do. I know two openings from last semester.',
                    'reply_to_id' => $replyMessage->id,
                ],
                [],
            );

            $communityPost = DiscussionPost::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'title' => 'End-of-semester study group meetups',
                ],
                [
                    'user_id' => $secondStudent->id,
                    'body' => 'Should we organize weekly meetups in the community chat or in person?',
                ],
            );

            DiscussionComment::query()->updateOrCreate(
                [
                    'discussion_post_id' => $communityPost->id,
                    'user_id' => $thirdStudent->id,
                    'body' => 'Weekly online check-ins in this community would work best for me.',
                ],
                [],
            );

            AcademicResource::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'name' => 'Community Guidelines.txt',
                ],
                [
                    'user_id' => $admin->id,
                    'type' => 'OTHER',
                    'size' => '2 KB',
                    'url' => null,
                    'description' => 'Simple community rules: be respectful, share useful materials, and help each other.',
                    'status' => 'approved',
                ],
            );

            Announcement::query()->updateOrCreate(
                [
                    'academic_group_id' => $community->id,
                    'title' => 'End-of-semester collaboration reminder',
                ],
                [
                    'user_id' => $admin->id,
                    'body' => 'Use this community to coordinate revision groups, share internship leads, and post official updates from your courses.',
                    'is_pinned' => true,
                ],
            );
        }

        $firstClassGroup = AcademicGroup::query()->classGroups()->first();
        if ($admin && $firstClassGroup) {
            Announcement::query()->updateOrCreate(
                [
                    'academic_group_id' => $firstClassGroup->id,
                    'title' => 'Assignment submission guidelines',
                ],
                [
                    'user_id' => $admin->id,
                    'body' => 'Upload draft materials to the Resources tab for peer review before final submission.',
                    'is_pinned' => true,
                ],
            );
        }

        foreach (User::query()->get() as $user) {
            Notification::query()->updateOrCreate(
                ['user_id' => $user->id, 'title' => 'Welcome to your academic workspace'],
                [
                    'type' => 'general',
                    'body' => 'Your dashboard now loads collaboration data from the backend.',
                    'link' => '/',
                ],
            );
        }

        $sampleStudent = User::query()->where('email', 'amina@student.edu')->first();
        $seededCommunity = AcademicGroup::query()->where('code', 'COMM-ALL')->first();
        if ($sampleStudent && $seededCommunity) {
            Notification::query()->updateOrCreate(
                [
                    'user_id' => $sampleStudent->id,
                    'title' => 'Official announcement',
                    'type' => 'announcement',
                ],
                [
                    'body' => 'End-of-semester collaboration reminder',
                    'link' => '/groups/'.$seededCommunity->id,
                    'academic_group_id' => $seededCommunity->id,
                ],
            );
        }
    }
}
