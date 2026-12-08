<?php

namespace Tests\Feature;

use App\Models\GameAttempt;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BubbleGameViewsTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): Student
    {
        return Student::create([
            'student_code' => 'VIEW-2026',
            'name' => 'Faris',
            'age' => 9,
            'pin' => '1234',
            'avatar' => 'lion',
            'stars' => 5,
        ]);
    }

    public function test_game_lobby_displays_all_three_stages_best_stars_and_nav_link(): void
    {
        $this->seed(LearningContentSeeder::class);
        $student = $this->makeStudent();

        GameAttempt::create([
            'student_id' => $student->id,
            'stage' => 'huruf',
            'score' => 140,
            'popped_count' => 10,
            'total_bubbles' => 10,
            'bounce_count' => 1,
            'swapped_count' => 0,
            'max_combo' => 7,
            'stars' => 3,
        ]);

        $resp = $this->actingAs($student, 'student')->get('/game');
        $resp->assertOk();
        $resp->assertSee('Penembak Buih Bintang');
        $resp->assertSee('Huruf Pantas');
        $resp->assertSee('Nombor Bintang');
        $resp->assertSee('Campuran BIM');
        $resp->assertSee('140');
        $resp->assertSee(route('game.play', 'huruf'), false);
        $resp->assertSee(route('game.play', 'nombor'), false);
        $resp->assertSee(route('game.play', 'campuran'), false);
        $resp->assertSee('Permainan');

        $html = $resp->getContent();
        $this->assertStringNotContainsString('#6c5ce7', strtolower($html));
        $this->assertStringNotContainsString('#8b5cf6', strtolower($html));
        $this->assertStringNotContainsString('GestureSpeak', $html);
    }

    public function test_game_play_renders_full_stage_pip_camera_controls_and_hides_floating_kiko_widget(): void
    {
        $this->seed(LearningContentSeeder::class);
        $student = $this->makeStudent();

        $resp = $this->actingAs($student, 'student')->get('/game/play/huruf?avatar=aisyah');
        $resp->assertOk();
        $resp->assertSee('id="bubble-stage-canvas"', false);
        $resp->assertSee('id="pip-canvas"', false);
        $resp->assertSee('id="btn-start-game"', false);
        $resp->assertSee('id="btn-pip-size"', false);
        $resp->assertSee('id="btn-pip-hint"', false);
        $resp->assertSee('id="btn-swap-bubble"', false);
        $resp->assertSee('<dialog id="game-victory-dialog"', false);
        $resp->assertSee('media/avatars/game/aisyah-idle.svg', false);
        $resp->assertSee('aisyah-move.svg', false);
        $resp->assertSee('media/avatars/game/aisyah-fire.svg', false);

        $html = $resp->getContent();
        $this->assertStringNotContainsString('kiko-pixel-', $html);
        $this->assertStringNotContainsString('class="kiko-widget"', $html);
        $this->assertStringNotContainsString('class="site-footer"', $html);
        $this->assertStringNotContainsString('aria-modal=', $html);
        $this->assertStringNotContainsString('#6c5ce7', strtolower($html));
    }

    public function test_guardian_child_report_displays_arcade_game_attempts_cleanly(): void
    {
        $this->seed(LearningContentSeeder::class);
        $parent = User::create([
            'name' => 'Encik Razak',
            'email' => 'razak@example.com',
            'password' => 'password',
            'role' => User::ROLE_PARENT,
            'is_approved' => true,
        ]);
        $student = $this->makeStudent();
        $student->guardians()->attach($parent->id, ['relationship' => User::ROLE_PARENT]);

        GameAttempt::create([
            'student_id' => $student->id,
            'stage' => 'campuran',
            'score' => 210,
            'popped_count' => 10,
            'total_bubbles' => 10,
            'bounce_count' => 1,
            'swapped_count' => 0,
            'max_combo' => 6,
            'stars' => 3,
        ]);

        $resp = $this->actingAs($parent, 'web')->get(route('guardian.child.show', $student));
        $resp->assertOk();
        $resp->assertSee('Sejarah Permainan Arked BIM');
        $resp->assertSee('Tahap 3: Campuran BIM');
        $resp->assertSee('210');
    }

    public function test_home_and_learn_hub_link_to_arcade_game_and_pass_hero_cta_constraints(): void
    {
        $this->seed(LearningContentSeeder::class);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Saya Murid');
        $home->assertSee('Ibu Bapa & Guru', false);
        $home->assertSee('Penembak Buih Bintang');

        // Verify .hero-cta-row contains at most 2 CTA links per UI-RULEBOOK.md §6.2
        $matched = preg_match('/<div class="hero-cta-row">(.*?)<\/div>/s', $home->getContent(), $m);
        $this->assertSame(1, $matched);
        $this->assertLessThanOrEqual(2, substr_count($m[1], '<a '));

        $student = $this->makeStudent();
        $hub = $this->actingAs($student, 'student')->get('/learn');
        $hub->assertOk();
        $hub->assertSee('Penembak Buih Bintang');
        $hub->assertSee(route('game.index'), false);
    }
}
