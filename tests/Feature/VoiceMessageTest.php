<?php

namespace Tests\Feature;

use App\Models\AcademicGroup;
use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoiceMessageTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroupWithStudents(): array
    {
        $university = University::query()->create(['name' => 'Voice University', 'code' => 'VOC', 'status' => 'Active']);
        $course = Course::factory()->create(['university_id' => $university->id, 'code' => 'BCS']);

        $group = AcademicGroup::query()->create([
            'university_id' => $university->id,
            'course_id' => $course->id,
            'name' => 'Voice Group',
            'code' => 'BCS-GROUP',
            'type' => 'class',
            'joined' => true,
            'accent' => 'primary',
        ]);

        $studentA = User::factory()->create(['role' => 'Student', 'university_id' => $university->id, 'course_id' => $course->id, 'year' => 'Year 1']);
        $studentB = User::factory()->create(['role' => 'Student', 'university_id' => $university->id, 'course_id' => $course->id, 'year' => 'Year 1']);

        $group->members()->sync([$studentA->id, $studentB->id]);

        return compact('university', 'course', 'group', 'studentA', 'studentB');
    }

    public function test_voice_message_uploads_stores_and_is_playable_by_group_members(): void
    {
        Storage::fake('public');

        $ctx = $this->makeGroupWithStudents();

        // 1. Upload the recorded voice blob as multipart/form-data.
        $resource = $this->actingAs($ctx['studentA'])->postJson('/api/resources', [
            'groupId' => $ctx['group']->id,
            'name' => 'voice-note.webm',
            'file' => UploadedFile::fake()->create('voice-note.webm', 40, 'audio/webm'),
        ])->assertCreated()->json('resource');

        $this->assertSame('AUDIO', $resource['type']);

        // The audio file is stored under the voice-messages folder.
        $path = str_replace('/storage/', '', $resource['url']);
        $this->assertStringStartsWith('voice-messages/', $path);
        Storage::disk('public')->assertExists($path);

        // 2. Share it as a chat message; this should auto-approve the resource.
        $message = $this->actingAs($ctx['studentA'])->postJson('/api/discussions/messages', [
            'groupId' => $ctx['group']->id,
            'body' => 'Shared audio',
            'attachment' => [
                'resourceId' => $resource['id'],
                'name' => $resource['name'],
                'type' => 'AUDIO',
                'size' => $resource['size'],
                'url' => $resource['url'],
                'mediaKind' => 'audio',
                'mime' => 'audio/webm',
                'duration' => 2.5,
            ],
        ])->assertCreated()->json('message');

        $this->assertSame('audio', $message['attachment']['mediaKind']);
        $this->assertSame('voice', $message['attachment']['attachmentType']);
        $this->assertNotEmpty($message['attachment']['viewUrl']);

        $this->assertDatabaseHas('academic_resources', [
            'id' => $resource['id'],
            'status' => 'approved',
            'university_id' => $ctx['university']->id,
        ]);

        // 3. Another member of the group can fetch (hear) the audio.
        $this->actingAs($ctx['studentB'])
            ->get("/api/resources/{$resource['id']}/file")
            ->assertOk();
    }

    public function test_voice_message_is_not_accessible_to_outside_students(): void
    {
        Storage::fake('public');

        $ctx = $this->makeGroupWithStudents();

        $resource = $this->actingAs($ctx['studentA'])->postJson('/api/resources', [
            'groupId' => $ctx['group']->id,
            'name' => 'voice-note.webm',
            'file' => UploadedFile::fake()->create('voice-note.webm', 40, 'audio/webm'),
        ])->assertCreated()->json('resource');

        $this->actingAs($ctx['studentA'])->postJson('/api/discussions/messages', [
            'groupId' => $ctx['group']->id,
            'body' => 'Shared audio',
            'attachment' => ['resourceId' => $resource['id'], 'mediaKind' => 'audio', 'type' => 'AUDIO'],
        ])->assertCreated();

        // A student from a different university / group cannot hear it.
        $otherUniversity = University::query()->create(['name' => 'Other University', 'code' => 'OTH', 'status' => 'Active']);
        $outsider = User::factory()->create(['role' => 'Student', 'university_id' => $otherUniversity->id, 'year' => 'Year 1']);

        $this->actingAs($outsider)
            ->get("/api/resources/{$resource['id']}/file")
            ->assertForbidden();
    }
}
