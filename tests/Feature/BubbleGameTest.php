<?php

namespace Tests\Feature;

use App\Http\Controllers\GameController;
use App\Models\GestureSample;
use App\Models\Student;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BubbleGameTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): Student
    {
        return Student::create([
            'student_code' => 'TEST-1001',
            'name' => 'Aina',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'cat',
            'stars' => 0,
        ]);
    }

    public function test_guest_is_redirected_to_student_login_from_game_routes(): void
    {
        $this->get('/game')->assertRedirect(route('student.login'));
        $this->get('/game/play/huruf')->assertRedirect(route('student.login'));
        $this->postJson('/game/play/huruf/submit', [
            'score' => 100,
            'popped_count' => 10,
            'total_bubbles' => 10,
            'bounce_count' => 0,
            'swapped_count' => 0,
            'max_combo' => 10,
        ])->assertStatus(401);
    }

    public function test_stage_pool_excludes_steps_and_short_sequences_but_includes_valid_trained_and_geometric_signs(): void
    {
        $this->seed(LearningContentSeeder::class);

        $frame63 = array_fill(0, 63, 0.1);

        GestureSample::create([
            'label' => 'ASSALAMUALAIKUM',
            'sample_type' => 'steps',
            'features' => [['name' => 'Langkah 1', 'f' => $frame63]],
        ]);

        GestureSample::create([
            'label' => 'MAAF',
            'sample_type' => 'sequence',
            'features' => array_fill(0, 5, $frame63),
        ]);

        GestureSample::create([
            'label' => 'TERIMA_KASIH',
            'sample_type' => 'sequence',
            'features' => array_fill(0, 10, $frame63),
        ]);

        GestureSample::create([
            'label' => 'G',
            'sample_type' => 'static',
            'features' => $frame63,
        ]);

        $controller = app(GameController::class);
        $mixedKeys = $controller->buildStagePool('campuran')->keyBy('ai_key');

        $this->assertTrue($mixedKeys->has('TERIMA_KASIH'));
        $this->assertFalse($mixedKeys->get('TERIMA_KASIH')['is_static']);
        $this->assertTrue($mixedKeys->has('G'));
        $this->assertTrue($mixedKeys->get('G')['is_static']);
        $this->assertTrue($mixedKeys->has('A'));
        $this->assertTrue($mixedKeys->has('5'));

        $this->assertFalse($mixedKeys->has('ASSALAMUALAIKUM'));
        $this->assertFalse($mixedKeys->has('MAAF'));
        $this->assertFalse($mixedKeys->has('KURA-KURA'));

        $hurufKeys = $controller->buildStagePool('huruf')->pluck('ai_key');
        $this->assertTrue($hurufKeys->contains('G'));
        $this->assertFalse($hurufKeys->contains('5'));
        $this->assertFalse($hurufKeys->contains('TERIMA_KASIH'));
    }

    public function test_invalid_stage_returns_404(): void
    {
        $this->seed(LearningContentSeeder::class);
        $student = $this->makeStudent();

        $this->actingAs($student, 'student')->get('/game/play/roket')->assertNotFound();
        $this->actingAs($student, 'student')->postJson('/game/play/roket/submit', [])->assertNotFound();
    }

    public function test_submit_awards_3_2_and_1_stars_accurately_and_increments_student_stars(): void
    {
        $this->seed(LearningContentSeeder::class);
        $student = $this->makeStudent();

        // 3 stars: 0 lives lost (bounce === 0) and swapped === 0
        $this->actingAs($student, 'student')
            ->postJson('/game/play/huruf/submit', [
                'score' => 180,
                'popped_count' => 10,
                'total_bubbles' => 10,
                'bounce_count' => 0,
                'swapped_count' => 0,
                'max_combo' => 10,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'stars' => 3, 'total_stars' => 3]);

        // 2 stars: 1 life lost (bounce <= 1) and swapped <= 1
        $this->actingAs($student, 'student')
            ->postJson('/game/play/nombor/submit', [
                'score' => 130,
                'popped_count' => 10,
                'total_bubbles' => 10,
                'bounce_count' => 1,
                'swapped_count' => 1,
                'max_combo' => 4,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'stars' => 2, 'total_stars' => 5]);

        // 1 star: 2 lives lost (bounce >= 2)
        $this->actingAs($student, 'student')
            ->postJson('/game/play/campuran/submit', [
                'score' => 100,
                'popped_count' => 10,
                'total_bubbles' => 10,
                'bounce_count' => 2,
                'swapped_count' => 0,
                'max_combo' => 2,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'stars' => 1, 'total_stars' => 6]);

        // 1 star: swapped >= 2 even with 0 bounces
        $this->actingAs($student, 'student')
            ->postJson('/game/play/huruf/submit', [
                'score' => 100,
                'popped_count' => 10,
                'total_bubbles' => 10,
                'bounce_count' => 0,
                'swapped_count' => 2,
                'max_combo' => 3,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'stars' => 1, 'total_stars' => 7]);

        $this->assertSame(7, $student->fresh()->stars);
        $this->assertSame(4, $student->gameAttempts()->count());
    }

    public function test_submit_rejects_incomplete_round_without_awarding_stars(): void
    {
        $this->seed(LearningContentSeeder::class);
        $student = $this->makeStudent();

        $this->actingAs($student, 'student')
            ->postJson('/game/play/huruf/submit', [
                'score' => 80,
                'popped_count' => 8,
                'total_bubbles' => 10,
                'bounce_count' => 0,
                'swapped_count' => 0,
                'max_combo' => 8,
            ])
            ->assertStatus(422);

        $this->assertSame(0, $student->fresh()->stars);
        $this->assertSame(0, $student->gameAttempts()->count());
    }
}
