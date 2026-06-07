<?php

namespace Tests\Feature;

use App\Models\AcademicGroup;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_community_and_assign_class_group_members(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $course = Course::factory()->create(['code' => 'BCS', 'name' => 'Computer Science']);

        $classGroup = AcademicGroup::query()->create([
            'course_id' => $course->id,
            'name' => 'Computer Science Academic Group',
            'code' => 'BCS-GROUP',
            'type' => 'class',
            'joined' => true,
            'accent' => 'primary',
        ]);

        $student = User::factory()->create([
            'role' => 'Student',
            'course_id' => $course->id,
            'course' => $course->name,
            'year' => 'Year 1',
        ]);

        $classGroup->members()->sync([$student->id]);

        $community = $this->actingAs($admin)->postJson('/api/admin/communities', [
            'name' => 'BCS Collaboration Hub',
            'code' => 'COMM-BCS',
            'description' => 'Shared community for BCS students.',
        ])->assertCreated()
            ->assertJsonPath('community.name', 'BCS Collaboration Hub')
            ->json('community');

        $this->actingAs($admin)->postJson("/api/admin/communities/{$community['id']}/groups", [
            'groupId' => $classGroup->id,
        ])->assertOk()
            ->assertJsonPath('assignedStudents', 1);

        $this->actingAs($student)->getJson('/api/communities')
            ->assertOk()
            ->assertJsonPath('communities.0.id', $community['id']);

        $this->actingAs($student)->getJson("/api/discussions/messages?groupId={$community['id']}")
            ->assertOk();
    }

    public function test_student_can_leave_and_rejoin_community_when_class_group_is_linked(): void
    {
        $course = Course::factory()->create(['code' => 'BIT', 'name' => 'Information Technology']);

        $classGroup = AcademicGroup::query()->create([
            'course_id' => $course->id,
            'name' => 'Information Technology Academic Group',
            'code' => 'BIT-GROUP',
            'type' => 'class',
            'joined' => true,
            'accent' => 'primary',
        ]);

        $student = User::factory()->create([
            'role' => 'Student',
            'course_id' => $course->id,
            'course' => $course->name,
            'year' => 'Year 1',
        ]);

        $classGroup->members()->sync([$student->id]);

        $community = AcademicGroup::query()->create([
            'name' => 'BIT Community',
            'code' => 'COMM-BIT',
            'type' => 'community',
            'joined' => true,
            'accent' => 'secondary',
        ]);

        $community->linkedClassGroups()->attach($classGroup->id);
        $community->members()->attach($student->id, ['left_at' => null]);

        $this->actingAs($student)->postJson("/api/communities/{$community->id}/leave")
            ->assertOk()
            ->assertJsonPath('left', true);

        $this->actingAs($student)->getJson("/api/discussions/messages?groupId={$community->id}")
            ->assertForbidden();

        $this->actingAs($student)->postJson("/api/communities/{$community->id}/join")
            ->assertOk()
            ->assertJsonPath('community.joined', true);

        $this->actingAs($student)->getJson("/api/discussions/messages?groupId={$community->id}")
            ->assertOk();
    }
}
