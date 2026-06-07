<?php

namespace Tests\Feature;

use App\Models\AcademicGroup;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnreadMessageCountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unread_counts_exclude_own_messages_and_clear_after_mark_read(): void
    {
        $course = Course::factory()->create([
            'code' => 'BCS',
            'name' => 'Computer Science',
        ]);

        $group = AcademicGroup::query()->create([
            'course_id' => $course->id,
            'name' => 'Computer Science Academic Group',
            'code' => 'BCS-GROUP',
            'type' => 'class',
            'joined' => true,
            'accent' => 'primary',
        ]);

        $studentA = User::factory()->create([
            'role' => 'Student',
            'course_id' => $course->id,
            'course' => $course->name,
            'year' => 'Year 1',
        ]);

        $studentB = User::factory()->create([
            'role' => 'Student',
            'course_id' => $course->id,
            'course' => $course->name,
            'year' => 'Year 1',
        ]);

        $group->members()->sync([$studentA->id, $studentB->id]);

        $this->actingAs($studentA)->postJson('/api/discussions/messages', [
            'groupId' => $group->id,
            'body' => 'Hello from A',
        ])->assertCreated();

        $this->actingAs($studentB)->getJson('/api/discussions/unread-counts')
            ->assertOk()
            ->assertJsonPath("counts.{$group->id}", 1)
            ->assertJsonPath('totals.class', 1)
            ->assertJsonPath('totals.all', 1);

        $this->actingAs($studentA)->getJson('/api/discussions/unread-counts')
            ->assertOk()
            ->assertJsonPath("counts.{$group->id}", 0);

        $this->actingAs($studentB)->postJson('/api/discussions/mark-read', [
            'groupId' => $group->id,
        ])->assertOk()
            ->assertJsonPath('read', true);

        $this->actingAs($studentB)->getJson('/api/discussions/unread-counts')
            ->assertOk()
            ->assertJsonPath("counts.{$group->id}", 0)
            ->assertJsonPath('totals.all', 0);

        $this->assertNotNull(
            DB::table('academic_group_user')
                ->where('user_id', $studentB->id)
                ->where('academic_group_id', $group->id)
                ->value('last_read_at')
        );
    }
}
