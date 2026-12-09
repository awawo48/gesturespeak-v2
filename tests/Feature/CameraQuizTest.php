<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Exercise;
use App\Models\GestureSample;
use App\Models\Sign;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CameraQuizTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): Student
    {
        return Student::create([
            'student_code' => 'CAM01',
            'name' => 'Aina',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'cat',
        ]);
    }

    private function makeCategory(string $slug, string $name): Category
    {
        return Category::create([
            'slug' => $slug,
            'name' => $name,
            'name_en' => $name,
            'description' => 'Modul '.$name,
            'icon' => 'book',
            'color' => '#26b0e5',
            'sort_order' => 1,
        ]);
    }

    public function test_category_quiz_mixes_up_to_two_camera_questions_at_the_end_with_fallback_options(): void
    {
        $student = $this->makeStudent();
        $cat = $this->makeCategory('huruf', 'Huruf');

        // 3 built-in AI-ready static signs + 2 non-trained static signs
        foreach (['A', 'B', 'C', 'Q', 'X'] as $i => $label) {
            Sign::create([
                'category_id' => $cat->id,
                'label' => $label,
                'word' => $label,
                'meaning_en' => 'Letter '.$label,
                'is_static' => true,
                'sort_order' => $i + 1,
            ]);
        }

        $resp = $this->actingAs($student, 'student')
            ->get(route('quiz.play', $cat));

        $resp->assertStatus(200);
        $resp->assertViewHas('hasCameraQuestions', true);
        $resp->assertSee('sign-camera-engine.js', false);
        $resp->assertSee('btn-quiz-start-camera', false);
        $resp->assertSee('btn-quiz-hint', false);
        $resp->assertSee('btn-quiz-skip', false);
        $resp->assertSee('btn-quiz-fallback-choice', false);

        $questions = $resp->viewData('questions');
        $this->assertCount(5, $questions);

        $types = $questions->pluck('type')->all();
        $this->assertSame(['choice', 'choice', 'choice', 'camera', 'camera'], $types);

        foreach ($questions->where('type', 'camera') as $camQ) {
            $this->assertContains($camQ['label'], ['A', 'B', 'C']);
            $this->assertCount(4, $camQ['options']);
            $this->assertContains($camQ['word'], $camQ['options']);
        }
    }

    public function test_category_quiz_stays_choice_only_when_no_signs_are_ai_ready(): void
    {
        $student = $this->makeStudent();
        $cat = $this->makeCategory('salam', 'Salam');

        foreach (['ASSALAMUALAIKUM', 'MAAF', 'TOLONG', 'TERIMA_KASIH', 'SELAMAT_PAGI'] as $i => $label) {
            Sign::create([
                'category_id' => $cat->id,
                'label' => $label,
                'word' => ucwords(strtolower(str_replace('_', ' ', $label))),
                'is_static' => false,
                'sort_order' => $i + 1,
            ]);
        }

        $resp = $this->actingAs($student, 'student')
            ->get(route('quiz.play', $cat));

        $resp->assertStatus(200);
        $resp->assertViewHas('hasCameraQuestions', false);

        $questions = $resp->viewData('questions');
        $this->assertCount(5, $questions);
        $this->assertTrue($questions->every(fn ($q) => $q['type'] === 'choice'));
    }

    public function test_dynamic_sign_requires_sequence_or_steps_sample_not_static_sample(): void
    {
        $cat = $this->makeCategory('keluarga', 'Keluarga');
        $dynWithStaticOnly = Sign::create([
            'category_id' => $cat->id,
            'label' => 'BAPA',
            'word' => 'Bapa',
            'is_static' => false,
            'sort_order' => 1,
        ]);
        $dynWithSequence = Sign::create([
            'category_id' => $cat->id,
            'label' => 'EMAK',
            'word' => 'Emak',
            'is_static' => false,
            'sort_order' => 2,
        ]);

        GestureSample::create([
            'label' => 'BAPA',
            'sample_type' => 'static',
            'features' => array_fill(0, 63, 0.1),
        ]);
        GestureSample::create([
            'label' => 'EMAK',
            'sample_type' => 'sequence',
            'features' => array_fill(0, 10, array_fill(0, 63, 0.1)),
        ]);

        $index = Sign::cameraReadyIndex();
        $this->assertFalse($dynWithStaticOnly->isCameraReady($index));
        $this->assertTrue($dynWithSequence->isCameraReady($index));
    }

    public function test_teacher_can_choose_camera_questions_in_exercise_and_student_plays_them(): void
    {
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);
        $student = $this->makeStudent();
        $teacher->students()->attach($student->id, ['relationship' => 'teacher']);

        $cat = $this->makeCategory('campuran', 'Campuran');
        $signA = Sign::create([
            'category_id' => $cat->id,
            'label' => 'A',
            'word' => 'A',
            'is_static' => true,
            'sort_order' => 1,
        ]);
        $signB = Sign::create([
            'category_id' => $cat->id,
            'label' => 'B',
            'word' => 'B',
            'is_static' => true,
            'sort_order' => 2,
        ]);
        $signUntrained = Sign::create([
            'category_id' => $cat->id,
            'label' => 'TIDAK_TERLATIH',
            'word' => 'Tidak Terlatih',
            'is_static' => false,
            'sort_order' => 3,
        ]);

        // Teacher views create form with camera readiness controls
        $this->actingAs($teacher)
            ->get(route('guardian.exercises.create'))
            ->assertStatus(200)
            ->assertSee('camera_sign_ids[]', false);

        // Teacher submits exercise picking A (camera), B (choice), and attempts untrained as camera (filtered out)
        $storeResp = $this->actingAs($teacher)->post(route('guardian.exercises.store'), [
            'title' => 'Latihan Kamera Minggu 1',
            'type' => 'choice',
            'sign_ids' => [$signA->id, $signB->id, $signUntrained->id],
            'camera_sign_ids' => [$signA->id, $signUntrained->id],
        ]);
        $storeResp->assertRedirect(route('guardian.exercises.index'));

        $exercise = Exercise::where('title', 'Latihan Kamera Minggu 1')->firstOrFail();
        $this->assertSame([$signA->id], $exercise->cameraItemIds());
        $this->assertSame('Pilihan + Kamera', $exercise->typeLabel());

        // Teacher index & show display camera summary
        $this->actingAs($teacher)
            ->get(route('guardian.exercises.show', $exercise))
            ->assertStatus(200)
            ->assertSee('1 soalan kamera AI', false);

        // Student plays teacher exercise: 2 choice questions first, then 1 camera question at end
        $playResp = $this->actingAs($student, 'student')
            ->get(route('quiz.exercise', $exercise));

        $playResp->assertStatus(200);
        $playResp->assertViewHas('hasCameraQuestions', true);

        $questions = $playResp->viewData('questions');
        $this->assertCount(3, $questions);
        $this->assertSame(['choice', 'choice', 'camera'], $questions->pluck('type')->all());
        $this->assertSame('A', $questions->last()['label']);
    }

    public function test_match_quiz_mode_returns_four_sign_pairs_and_accepts_submission(): void
    {
        $student = $this->makeStudent();
        $cat = $this->makeCategory('haiwan', 'Haiwan');

        foreach (['KUCING', 'ARNAB', 'BURUNG', 'IKAN', 'GAJAH'] as $i => $label) {
            Sign::create([
                'category_id' => $cat->id,
                'label' => $label,
                'word' => ucfirst(strtolower($label)),
                'meaning_en' => strtolower($label),
                'is_static' => false,
                'sort_order' => $i + 1,
            ]);
        }

        $indexResp = $this->actingAs($student, 'student')->get(route('quiz.index'));
        $indexResp->assertOk();
        $indexResp->assertSee('Padan Pasangan', false);
        $indexResp->assertSee(route('quiz.play', ['category' => $cat, 'mode' => 'match']), false);

        $playResp = $this->actingAs($student, 'student')
            ->get(route('quiz.play', ['category' => $cat, 'mode' => 'match']));

        $playResp->assertOk();
        $playResp->assertViewHas('mode', 'match');
        $playResp->assertViewHas('hasCameraQuestions', false);
        $playResp->assertSee('Meja Kad Pasangan', false);
        $playResp->assertSee('Perlahan 0.5x', false);
        $playResp->assertDontSee('heart-full', false);
        $playResp->assertDontSee('Nyawa:', false);

        $questions = $playResp->viewData('questions');
        $this->assertCount(1, $questions);
        $this->assertSame('match', $questions[0]['type']);
        $this->assertCount(4, $questions[0]['items']);
        $this->assertCount(4, $questions[0]['options']);

        $leftIds = collect($questions[0]['items'])->pluck('id')->sort()->values()->all();
        $rightIds = collect($questions[0]['options'])->pluck('id')->sort()->values()->all();
        $this->assertSame($leftIds, $rightIds);

        $submitResp = $this->actingAs($student, 'student')
            ->postJson(route('quiz.submit', $cat), [
                'score' => 4,
                'total' => 4,
                'mode' => 'match',
            ]);

        $submitResp->assertOk()
            ->assertJson([
                'success' => true,
                'stars' => 3,
                'score' => 4,
                'total' => 4,
            ]);

        $this->assertDatabaseHas('quiz_attempts', [
            'student_id' => $student->id,
            'category_id' => $cat->id,
            'mode' => 'match',
            'score' => 4,
            'total' => 4,
            'stars' => 3,
        ]);
    }
}
