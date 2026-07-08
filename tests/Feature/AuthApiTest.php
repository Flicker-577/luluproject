<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_can_register_and_receives_their_dashboard_redirect(): void
    {
        $university = University::query()->create(['name' => 'Test University', 'code' => 'TST', 'status' => 'Active']);
        $course = Course::factory()->create(['name' => 'Computer Science', 'university_id' => $university->id]);

        $response = $this->withHeader('Origin', 'http://localhost')->postJson('/api/register', [
            'name' => 'Jane Student',
            'universityId' => $university->id,
            'regNumber' => 'BCS-200',
            'email' => 'jane@student.edu',
            'courseId' => $course->id,
            'year' => 'Year 1',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'jane@student.edu')
            ->assertJsonPath('user.role', 'Student')
            ->assertJsonPath('user.universityId', $university->id)
            ->assertJsonPath('redirect', '/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'jane@student.edu',
            'course_id' => $course->id,
            'university_id' => $university->id,
        ]);
    }

    public function test_an_admin_logs_in_and_receives_the_admin_dashboard_redirect(): void
    {
        User::factory()->create([
            'name' => 'Grace Wanjiku',
            'email' => 'grace@student.edu',
            'role' => 'Admin',
            'password' => 'password',
        ]);

        $response = $this->withHeader('Origin', 'http://localhost')->postJson('/api/login', [
            'email' => 'grace@student.edu',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'Admin')
            ->assertJsonPath('redirect', '/admin');

        $this->assertAuthenticated();
    }

    public function test_authenticated_users_can_update_profile_fields_without_changing_role(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'role' => 'Student',
            'course' => 'Computer Science',
        ]);

        $this->actingAs($user);

        $response = $this->putJson('/api/user', [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'course' => 'Information Systems',
            'classGroup' => 'BIS 2',
            'bio' => 'Focused on academic collaboration.',
            'role' => 'Admin',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.name', 'New Name')
            ->assertJsonPath('user.email', 'new@example.com')
            ->assertJsonPath('user.course', 'Information Systems')
            ->assertJsonPath('user.classGroup', 'BIS 2')
            ->assertJsonPath('user.role', 'Student');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'new@example.com',
            'course' => 'Information Systems',
            'class_group' => 'BIS 2',
            'role' => 'Student',
        ]);
    }
}
