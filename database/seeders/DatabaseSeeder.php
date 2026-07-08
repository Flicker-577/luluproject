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
use App\Models\University;
use App\Models\User;
use App\Services\GroupAccess;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Platform owner. Has no single university and can manage everything.
        User::query()->updateOrCreate(
            ['email' => 'super@admin.com'],
            [
                'name' => 'Platform Super Admin',
                'university_id' => null,
                'role' => 'Super Admin',
                'access_status' => 'Active',
                'avatar' => 'SA',
                'password' => Hash::make('password'),
            ],
        );

        $blueprint = [
            [
                'code' => 'KIUT',
                'name' => 'Kampala International University in Tanzania',
                'domain' => 'kiut.ac.tz',
                'admin' => ['name' => 'Asha Admin', 'email' => 'admin@kiut.ac.tz', 'avatar' => 'AA'],
                'courses' => [
                    ['code' => 'BCS', 'name' => 'Computer Science', 'department' => 'School of Computing', 'level' => 'Bachelor'],
                    ['code' => 'BIT', 'name' => 'Information Technology', 'department' => 'School of Computing', 'level' => 'Diploma'],
                ],
                'students' => [
                    ['Amina Yusuf', 'amina@kiut.ac.tz', 'KIUT-BCS-001', 'Year 1', 'BCS'],
                    ['Samuel Mushi', 'samuel@kiut.ac.tz', 'KIUT-BCS-002', 'Year 2', 'BCS'],
                    ['Brian Otieno', 'brian@kiut.ac.tz', 'KIUT-BIT-001', 'Year 1', 'BIT'],
                    ['Diana Wambura', 'diana@kiut.ac.tz', 'KIUT-BIT-002', 'Year 3', 'BIT'],
                ],
            ],
            [
                'code' => 'UDSM',
                'name' => 'University of Dar es Salaam',
                'domain' => 'udsm.ac.tz',
                'admin' => ['name' => 'Baraka Admin', 'email' => 'admin@udsm.ac.tz', 'avatar' => 'BA'],
                'courses' => [
                    // Same course code (BCS) as KIUT on purpose, to prove per-university uniqueness.
                    ['code' => 'BCS', 'name' => 'Computer Science', 'department' => 'College of ICT', 'level' => 'Bachelor'],
                    ['code' => 'BSE', 'name' => 'Software Engineering', 'department' => 'College of ICT', 'level' => 'Bachelor'],
                ],
                'students' => [
                    ['Kevin Mwak. Juma', 'kevin@udsm.ac.tz', 'UDSM-BCS-001', 'Year 1', 'BCS'],
                    ['Hawa Chande', 'hawa@udsm.ac.tz', 'UDSM-BCS-002', 'Year 2', 'BCS'],
                    ['Ian Massawe', 'ian@udsm.ac.tz', 'UDSM-BSE-001', 'Year 1', 'BSE'],
                    ['Joyce Wanjiru', 'joyce@udsm.ac.tz', 'UDSM-BSE-002', 'Year 4', 'BSE'],
                ],
            ],
        ];

        foreach ($blueprint as $data) {
            $this->seedUniversity($data);
        }
    }

    private function seedUniversity(array $data): void
    {
        $university = University::query()->updateOrCreate(
            ['code' => $data['code']],
            [
                'name' => $data['name'],
                'domain' => $data['domain'],
                'status' => 'Active',
            ],
        );

        $admin = User::query()->updateOrCreate(
            ['email' => $data['admin']['email']],
            [
                'name' => $data['admin']['name'],
                'university_id' => $university->id,
                'role' => 'Admin',
                'access_status' => 'Active',
                'avatar' => $data['admin']['avatar'],
                'password' => Hash::make('password'),
            ],
        );

        foreach ($data['courses'] as $course) {
            Course::query()->updateOrCreate(
                ['university_id' => $university->id, 'code' => $course['code']],
                [...$course, 'university_id' => $university->id, 'is_active' => true],
            );
        }

        foreach ($data['students'] as [$name, $email, $reg, $year, $courseCode]) {
            $course = Course::query()
                ->where('university_id', $university->id)
                ->where('code', $courseCode)
                ->first();

            $parts = explode(' ', $name);
            $avatar = strtoupper(substr($parts[0], 0, 1).substr(end($parts), 0, 1));

            User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'university_id' => $university->id,
                    'reg_number' => $reg,
                    'course_id' => $course?->id,
                    'course' => $course?->name,
                    'year' => $year,
                    'class_group' => "{$courseCode}-GROUP",
                    'role' => 'Student',
                    'access_status' => 'Active',
                    'avatar' => $avatar,
                    'password' => Hash::make('password'),
                ],
            );
        }

        // Build the auto class group per course and assign its students.
        foreach (Course::query()->where('university_id', $university->id)->get() as $course) {
            $group = AcademicGroup::query()->updateOrCreate(
                ['course_id' => $course->id],
                [
                    'university_id' => $university->id,
                    'name' => "{$course->name} Academic Group",
                    'code' => "{$course->code}-GROUP",
                    'description' => "Academic group for {$course->name} at {$university->name}.",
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

            $this->seedGroupConversation($group, $university->id, $admin->id, $studentIds->all());
        }

        $this->seedCommunity($university, $admin->id);
    }

    private function seedGroupConversation(AcademicGroup $group, int $universityId, int $adminId, array $studentIds): void
    {
        if (empty($studentIds)) {
            return;
        }

        $first = $studentIds[0];
        $second = $studentIds[1] ?? $first;

        GroupMessage::query()->updateOrCreate(
            ['academic_group_id' => $group->id, 'user_id' => $first, 'body' => "Welcome to {$group->name}. Share notes and ask questions here."],
            ['university_id' => $universityId],
        );

        GroupMessage::query()->updateOrCreate(
            ['academic_group_id' => $group->id, 'user_id' => $second, 'body' => 'Thanks! Looking forward to collaborating with everyone.'],
            ['university_id' => $universityId],
        );

        DiscussionPost::query()->updateOrCreate(
            ['academic_group_id' => $group->id, 'title' => 'Revision plan for this semester'],
            ['university_id' => $universityId, 'user_id' => $first, 'body' => 'Let us coordinate weekly revision sessions and share past papers.'],
        );

        Announcement::query()->updateOrCreate(
            ['academic_group_id' => $group->id, 'title' => 'Resource submission guidelines'],
            [
                'university_id' => $universityId,
                'user_id' => $adminId,
                'body' => 'Upload study materials via the chat attach button so they are shared with the whole group.',
                'is_pinned' => true,
            ],
        );

        // Seed one playable voice message so testers can verify audio playback.
        $this->seedVoiceMessage($group, $universityId, $first);
    }

    private function seedVoiceMessage(AcademicGroup $group, int $universityId, int $authorId): void
    {
        $fileName = "seed-voice-group-{$group->id}.wav";
        $path = "voice-messages/{$fileName}";

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, $this->generateToneWav(1.2));
        }

        $size = Storage::disk('public')->size($path);

        $message = GroupMessage::query()->updateOrCreate(
            ['academic_group_id' => $group->id, 'user_id' => $authorId, 'body' => 'Shared audio'],
            [
                'university_id' => $universityId,
                'attachment' => [
                    'name' => 'Welcome voice note.wav',
                    'type' => 'AUDIO',
                    'mediaKind' => 'audio',
                    'attachmentType' => 'voice',
                    'mime' => 'audio/wav',
                    'duration' => 1.2,
                ],
            ],
        );

        $resource = AcademicResource::query()->updateOrCreate(
            ['group_message_id' => $message->id],
            [
                'university_id' => $universityId,
                'academic_group_id' => $group->id,
                'user_id' => $authorId,
                'name' => 'Welcome voice note.wav',
                'type' => 'AUDIO',
                'size' => $this->humanSize($size),
                'url' => '/storage/'.$path,
                'description' => "Voice note shared in {$group->name}.",
                'status' => 'approved',
            ],
        );

        $message->update(['attachment' => array_merge($message->attachment ?? [], [
            'resourceId' => $resource->id,
        ])]);
    }

    private function seedCommunity(University $university, int $adminId): void
    {
        $classGroups = AcademicGroup::query()
            ->where('university_id', $university->id)
            ->classGroups()
            ->get();

        if ($classGroups->isEmpty()) {
            return;
        }

        $community = AcademicGroup::query()->updateOrCreate(
            ['university_id' => $university->id, 'code' => 'COMM-'.$university->code],
            [
                'course_id' => null,
                'created_by' => $adminId,
                'name' => "{$university->name} Community",
                'description' => "Cross-course community for all {$university->name} students.",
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

        $member = $community->activeMembers()->where('role', 'Student')->first();

        GroupMessage::query()->updateOrCreate(
            ['academic_group_id' => $community->id, 'user_id' => $adminId, 'body' => "Welcome to the {$university->name} community space."],
            ['university_id' => $university->id],
        );

        if ($member) {
            GroupMessage::query()->updateOrCreate(
                ['academic_group_id' => $community->id, 'user_id' => $member->id, 'body' => 'Great to meet students from other courses here!'],
                ['university_id' => $university->id],
            );
        }
    }

    private function generateToneWav(float $seconds, int $sampleRate = 8000, int $frequency = 440): string
    {
        $numSamples = (int) ($sampleRate * $seconds);
        $data = '';

        for ($i = 0; $i < $numSamples; $i++) {
            $sample = (int) (0.3 * 32767 * sin(2 * M_PI * $frequency * ($i / $sampleRate)));
            $data .= pack('v', $sample & 0xFFFF);
        }

        $subchunk2 = strlen($data);
        $byteRate = $sampleRate * 2;

        $header = 'RIFF'
            .pack('V', 36 + $subchunk2)
            .'WAVE'
            .'fmt '
            .pack('V', 16)
            .pack('v', 1)
            .pack('v', 1)
            .pack('V', $sampleRate)
            .pack('V', $byteRate)
            .pack('v', 2)
            .pack('v', 16)
            .'data'
            .pack('V', $subchunk2);

        return $header.$data;
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = max($bytes, 0);
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, $unit === 0 ? 0 : 1).' '.$units[$unit];
    }
}
