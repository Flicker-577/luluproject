<?php

namespace Tests\Feature;

use App\Models\AcademicGroup;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupMessagingVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_in_the_same_group_can_read_and_reply_to_each_others_messages(): void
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

        $message = $this->actingAs($studentA)->postJson('/api/discussions/messages', [
            'groupId' => $group->id,
            'body' => 'Can someone review my database notes?',
        ])->assertCreated()
            ->assertJsonPath('message.authorId', $studentA->id)
            ->json('message');

        $this->actingAs($studentB)->getJson("/api/discussions/messages?groupId={$group->id}")
            ->assertOk()
            ->assertJsonPath('messages.0.id', $message['id'])
            ->assertJsonPath('messages.0.body', 'Can someone review my database notes?')
            ->assertJsonPath('messages.0.authorId', $studentA->id);

        $this->actingAs($studentB)->postJson('/api/discussions/messages', [
            'groupId' => $group->id,
            'body' => 'Yes, I will check them now.',
            'replyToId' => $message['id'],
        ])->assertCreated()
            ->assertJsonPath('message.authorId', $studentB->id)
            ->assertJsonPath('message.replyTo.id', $message['id'])
            ->assertJsonPath('message.replyTo.body', 'Can someone review my database notes?');
    }

    public function test_student_cannot_read_messages_from_a_group_they_do_not_share(): void
    {
        $courseA = Course::factory()->create(['code' => 'BCS', 'name' => 'Computer Science']);
        $courseB = Course::factory()->create(['code' => 'BIT', 'name' => 'Information Technology']);

        $groupA = AcademicGroup::query()->create([
            'course_id' => $courseA->id,
            'name' => 'Computer Science Academic Group',
            'code' => 'BCS-GROUP',
            'type' => 'class',
            'joined' => true,
            'accent' => 'primary',
        ]);

        $student = User::factory()->create([
            'role' => 'Student',
            'course_id' => $courseB->id,
            'course' => $courseB->name,
            'year' => 'Year 1',
        ]);

        $this->actingAs($student)
            ->getJson("/api/discussions/messages?groupId={$groupA->id}")
            ->assertForbidden();
    }
}
