<?php

namespace Tests\Feature;

use App\Models\AcademicGroup;
use App\Models\Course;
use App\Models\GroupMessage;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiUniversityIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build a self-contained university with an admin, a student, a class
     * group and one message from the student.
     *
     * @return array{university: University, admin: User, student: User, group: AcademicGroup, message: GroupMessage}
     */
    private function makeUniversity(string $code): array
    {
        $university = University::query()->create(['name' => "University {$code}", 'code' => $code, 'status' => 'Active']);

        $admin = User::factory()->create(['role' => 'Admin', 'university_id' => $university->id]);

        $course = Course::factory()->create([
            'university_id' => $university->id,
            'code' => 'BCS',
            'name' => "Computer Science {$code}",
        ]);

        $group = AcademicGroup::query()->create([
            'university_id' => $university->id,
            'course_id' => $course->id,
            'name' => "CS Group {$code}",
            'code' => 'BCS-GROUP',
            'type' => 'class',
            'joined' => true,
            'accent' => 'primary',
        ]);

        $student = User::factory()->create([
            'role' => 'Student',
            'university_id' => $university->id,
            'course_id' => $course->id,
            'year' => 'Year 1',
        ]);

        $group->members()->sync([$student->id]);

        $message = GroupMessage::query()->create([
            'university_id' => $university->id,
            'academic_group_id' => $group->id,
            'user_id' => $student->id,
            'body' => "Hello from {$code}",
        ]);

        return compact('university', 'admin', 'student', 'group', 'message');
    }

    public function test_university_admin_only_sees_their_own_courses_and_students(): void
    {
        $a = $this->makeUniversity('AAA');
        $b = $this->makeUniversity('BBB');

        // Admin A sees only University A courses.
        $this->actingAs($a['admin'])->getJson('/api/courses?admin=1')
            ->assertOk()
            ->assertJsonCount(1, 'courses')
            ->assertJsonPath('courses.0.universityId', $a['university']->id);

        // Admin A sees only University A students.
        $studentsA = $this->actingAs($a['admin'])->getJson('/api/admin/students')
            ->assertOk()
            ->json('students');

        $this->assertCount(1, $studentsA);
        $this->assertSame($a['student']->id, $studentsA[0]['id']);

        // Admin A never receives University B's messages (results are scoped out).
        $this->actingAs($a['admin'])
            ->getJson("/api/discussions/messages?groupId={$b['group']->id}")
            ->assertOk()
            ->assertJsonCount(0, 'messages');

        // And can read their own university's conversation.
        $this->actingAs($a['admin'])
            ->getJson("/api/discussions/messages?groupId={$a['group']->id}")
            ->assertOk()
            ->assertJsonCount(1, 'messages');
    }

    public function test_student_cannot_access_another_universitys_group_messages(): void
    {
        $a = $this->makeUniversity('AAA');
        $b = $this->makeUniversity('BBB');

        $this->actingAs($a['student'])
            ->getJson("/api/discussions/messages?groupId={$b['group']->id}")
            ->assertForbidden();

        // Student A only sees their own university's groups.
        $groups = $this->actingAs($a['student'])->getJson('/api/groups')
            ->assertOk()
            ->json('groups');

        foreach ($groups as $group) {
            $this->assertSame($a['university']->id, $group['universityId']);
        }
    }

    public function test_super_admin_can_see_all_universities(): void
    {
        $a = $this->makeUniversity('AAA');
        $this->makeUniversity('BBB');

        $superAdmin = User::factory()->create(['role' => 'Super Admin', 'university_id' => null]);

        $this->actingAs($superAdmin)->getJson('/api/admin/universities')
            ->assertOk()
            ->assertJsonCount(2, 'universities');

        // Super Admin sees courses from every university.
        $this->actingAs($superAdmin)->getJson('/api/courses?admin=1')
            ->assertOk()
            ->assertJsonCount(2, 'courses');
    }

    public function test_university_admin_cannot_manage_universities(): void
    {
        $a = $this->makeUniversity('AAA');

        $this->actingAs($a['admin'])->getJson('/api/admin/universities')
            ->assertForbidden();
    }

    public function test_course_code_can_repeat_across_universities(): void
    {
        $a = $this->makeUniversity('AAA');
        $b = $this->makeUniversity('BBB');

        // Both universities already have a "BCS" course created without conflict.
        $this->assertDatabaseHas('courses', ['university_id' => $a['university']->id, 'code' => 'BCS']);
        $this->assertDatabaseHas('courses', ['university_id' => $b['university']->id, 'code' => 'BCS']);
    }
}
