<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    public function test_backend_login_uses_database_session_and_points_admin_to_backend_dashboard(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'Admin',
            'password' => 'password',
        ]);

        $response = $this->postJson('/backend/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('redirect', '/backend/admin/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseCount('sessions', 1);

        $this->get('/backend/dashboard')->assertRedirect('/backend/admin/dashboard');
        $this->getJson('/backend/admin/dashboard')->assertOk()->assertJsonPath('dashboard', 'admin');
    }

    public function test_backend_register_points_student_to_backend_dashboard(): void
    {
        $university = University::query()->create(['name' => 'Test University', 'code' => 'TST', 'status' => 'Active']);
        $course = Course::factory()->create(['name' => 'Computer Science', 'university_id' => $university->id]);

        $response = $this->postJson('/backend/register', [
            'name' => 'Jane Student',
            'universityId' => $university->id,
            'regNumber' => 'BCS-202',
            'email' => 'jane@example.com',
            'courseId' => $course->id,
            'year' => 'Year 1',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('redirect', '/backend/student/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseCount('sessions', 1);
        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'course_id' => $course->id,
        ]);

        $this->get('/backend/dashboard')->assertRedirect('/backend/student/dashboard');
        $this->getJson('/backend/student/dashboard')->assertOk()->assertJsonPath('dashboard', 'student');
    }

    public function test_admin_can_create_course_and_students_can_search_it(): void
    {
        $admin = User::factory()->create([
            'role' => 'Admin',
            'password' => 'password',
        ]);

        $this->actingAs($admin);

        $this->postJson('/backend/courses', [
            'code' => 'BIS',
            'name' => 'Information Systems',
            'department' => 'School of Computing',
            'level' => 'Diploma',
        ])->assertCreated()
            ->assertJsonPath('course.code', 'BIS')
            ->assertJsonPath('course.level', 'Diploma');

        $this->getJson('/backend/courses?search=systems')
            ->assertOk()
            ->assertJsonPath('courses.0.name', 'Information Systems');
    }
}
