<?php

namespace Tests\Feature;

use App\Models\AcademicGroup;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\DiscussionPost;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_announcement_and_student_can_view_it(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $course = Course::factory()->create();
        $group = AcademicGroup::query()->create([
            'course_id' => $course->id,
            'name' => 'Test Group',
            'code' => 'TEST-GROUP',
            'type' => 'class',
            'joined' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'Student',
            'course_id' => $course->id,
        ]);
        $group->members()->sync([$student->id]);

        $this->actingAs($admin)->postJson('/api/admin/announcements', [
            'groupId' => $group->id,
            'title' => 'Exam timetable released',
            'body' => 'Check the resources tab for the final exam schedule.',
        ])->assertCreated()
            ->assertJsonPath('announcement.title', 'Exam timetable released');

        $this->actingAs($student)->getJson("/api/announcements?groupId={$group->id}")
            ->assertOk()
            ->assertJsonPath('announcements.0.title', 'Exam timetable released');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->id,
            'type' => 'announcement',
            'title' => 'Official announcement',
        ]);
    }

    public function test_student_can_search_resources_and_topics_in_accessible_groups(): void
    {
        $course = Course::factory()->create();
        $group = AcademicGroup::query()->create([
            'course_id' => $course->id,
            'name' => 'Algorithms Group',
            'code' => 'ALG-GROUP',
            'type' => 'class',
            'joined' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'Student',
            'course_id' => $course->id,
        ]);
        $group->members()->sync([$student->id]);

        DiscussionPost::query()->create([
            'academic_group_id' => $group->id,
            'user_id' => $student->id,
            'title' => 'Graph algorithms revision',
            'body' => 'Let us compare Dijkstra and Bellman-Ford notes.',
        ]);

        Announcement::query()->create([
            'academic_group_id' => $group->id,
            'user_id' => $student->id,
            'title' => 'Lab session moved',
            'body' => 'Friday lab starts at 10:00 instead of 09:00.',
            'is_pinned' => true,
        ]);

        $this->actingAs($student)->getJson('/api/search?q=graph')
            ->assertOk()
            ->assertJsonPath('results.topics.0.title', 'Graph algorithms revision');
    }

    public function test_resource_approval_creates_notification_for_uploader(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $student = User::factory()->create(['role' => 'Student']);

        $resource = \App\Models\AcademicResource::query()->create([
            'user_id' => $student->id,
            'name' => 'Lecture Notes.pdf',
            'type' => 'PDF',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->putJson("/api/admin/resources/{$resource->id}", [
            'status' => 'approved',
        ])->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->id,
            'type' => 'resource_moderation',
            'title' => 'Resource approved',
        ]);
    }

    public function test_admin_can_fetch_engagement_report(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        User::factory()->count(2)->create(['role' => 'Student']);

        $this->actingAs($admin)->getJson('/api/admin/reports/engagement')
            ->assertOk()
            ->assertJsonStructure([
                'students',
                'groupBreakdown',
                'totals' => ['messages', 'resources', 'topics', 'comments'],
            ]);
    }

    public function test_student_can_mark_notification_as_read(): void
    {
        $student = User::factory()->create(['role' => 'Student']);
        $notification = Notification::query()->create([
            'user_id' => $student->id,
            'type' => 'general',
            'title' => 'Test alert',
            'body' => 'Sample body',
        ]);

        $this->actingAs($student)->postJson("/api/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('notification.isRead', true);
    }
}
