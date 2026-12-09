<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherRegistrationProofTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_register_with_school_name_and_teacher_card_proof(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('kad-guru.pdf', 120, 'application/pdf');

        $response = $this->post(route('register'), [
            'name' => 'Cikgu Aina',
            'email' => 'aina@sekolah.edu.my',
            'role' => User::ROLE_TEACHER,
            'school_name' => 'SK Taman Melawati',
            'teacher_card' => $file,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('guardian.pending'));

        $teacher = User::where('email', 'aina@sekolah.edu.my')->firstOrFail();
        $this->assertSame(User::STATUS_PENDING, $teacher->status);
        $this->assertSame('SK Taman Melawati', $teacher->school_name);
        $this->assertNotNull($teacher->teacher_card_path);
        $this->assertStringStartsWith('teacher-cards/', $teacher->teacher_card_path);
        Storage::disk('public')->assertExists($teacher->teacher_card_path);

        $this->actingAs($teacher)
            ->get(route('guardian.pending'))
            ->assertOk()
            ->assertSee('SK Taman Melawati')
            ->assertSee('Dimuat naik');
    }

    public function test_teacher_can_register_without_optional_proof_and_invalid_file_is_rejected(): void
    {
        Storage::fake('public');

        $this->post(route('register'), [
            'name' => 'Cikgu Tanpa Fail',
            'email' => 'tanpafail@sekolah.edu.my',
            'role' => User::ROLE_TEACHER,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('guardian.pending'));

        $teacher = User::where('email', 'tanpafail@sekolah.edu.my')->firstOrFail();
        $this->assertNull($teacher->school_name);
        $this->assertNull($teacher->teacher_card_path);

        auth()->logout();

        $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');
        $this->post(route('register'), [
            'name' => 'Cikgu Fail Salah',
            'email' => 'failsalah@sekolah.edu.my',
            'role' => User::ROLE_TEACHER,
            'teacher_card' => $badFile,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('teacher_card');
    }
}
