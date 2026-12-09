<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Sign;
use App\Models\SignProgress;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KidPortalHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_kid_portal_hub_renders_figcraft_unified_hero_and_emojis(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Cikgu Sarah',
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);

        $catGreetings = Category::create([
            'slug' => 'ucapan-harian',
            'name' => 'Ucapan Harian',
            'name_en' => 'Daily Greetings',
            'description' => 'Isyarat ucapan',
            'icon' => 'ucapan',
            'color' => '#26b0e5',
            'sort_order' => 1,
        ]);

        $sign = Sign::create([
            'category_id' => $catGreetings->id,
            'label' => 'TERIMAKASIH',
            'word' => 'Terima Kasih',
            'meaning_en' => 'Thank you',
            'instructions' => 'Sentuh bibir dan gerak ke hadapan.',
            'is_static' => true,
            'sort_order' => 1,
        ]);

        $student = Student::create([
            'student_code' => 'ADAM-1234',
            'name' => 'Adam',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'lion',
            'stars' => 120,
            'teacher_note' => '5 isyarat salam · Kumpul 20 bintang bonus',
            'teacher_note_by' => $teacher->id,
            'assigned_category_id' => $catGreetings->id,
        ]);

        SignProgress::create([
            'student_id' => $student->id,
            'sign_id' => $sign->id,
            'viewed_at' => now(),
            'practice_count' => 3,
            'best_confidence' => 0.96,
            'mastered' => true,
        ]);

        $response = $this->actingAs($student, 'student')->get(route('learn.hub'));

        $response->assertStatus(200);

        // Student Pixel v2 avatar (mapped from legacy lion -> adam) and greeting
        $response->assertSee('media/avatars/avatar-adam-head.svg', false);
        $response->assertSee('Hai, Adam', false);

        // Unified Hero Quest HUD Elements (Figma 1:1927)
        $response->assertSee('hero-master-console', false);
        $response->assertSee('Misi minggu ini', false);
        $response->assertSee('ADAM-1234', false);
        $response->assertSee('Dengar Suara Kiko', false);
        $response->assertSee('kiko-pixel-happy.svg', false);
        $response->assertSee('120', false);
        $response->assertSee('Tahap 5', false);

        // Teacher Quest Pill in Hero HUD
        $response->assertSee('Tugasan Cikgu Sarah: Modul Ucapan Harian', false);
        $response->assertSee(route('learn.category', $catGreetings), false);

        // Verification of user requested removals:
        $response->assertDontSee('Tahun 2 Pintar', false);
        $response->assertDontSee('SK Seri Cilik', false);
        $response->assertDontSee('Hantar: Khamis', false);

        // Quick-Action Cards (Kamera AI + Kuiz Bintang)
        $response->assertSee('Latihan Kamera AI Langsung', false);
        $response->assertSee('Buka Kamera', false);
        $response->assertSee('Cabaran Kuiz Bintang', false);
        $response->assertSee('Main Kuiz', false);

        // Learning Worlds Grid
        $response->assertSee('Pilih Dunia Modul BIM', false);
        $response->assertSee('module-grid', false);
        $response->assertSee('Tugasan cikgu', false);
        $response->assertSee('Ulang kaji', false);

        // Recent Shelf
        $response->assertSee('Latihan Terkini Anda', false);
        $response->assertSee('Terima Kasih', false);
        $response->assertSee('Padanan: 96%', false);
        $response->assertDontSee('10000%', false);
        $response->assertSee('Dikuasai', false);
    }

    public function test_kid_portal_hub_handles_100_percent_confidence_and_teacher_exercise(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Cikgu Rahman',
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);

        $cat = Category::create([
            'slug' => 'nombor-bim',
            'name' => 'Nombor BIM',
            'name_en' => 'Numbers',
            'description' => 'Isyarat nombor',
            'icon' => 'nombor',
            'color' => '#ffe942',
            'sort_order' => 1,
        ]);

        $sign = Sign::create([
            'category_id' => $cat->id,
            'label' => 'SATU',
            'word' => 'Satu',
            'meaning_en' => 'One',
            'instructions' => 'Tunjuk jari telunjuk ke atas.',
            'is_static' => true,
            'sort_order' => 1,
        ]);

        $student = Student::create([
            'student_code' => 'SITI-5678',
            'name' => 'Siti',
            'age' => 7,
            'pin' => '5678',
            'avatar' => 'rabbit',
            'stars' => 80,
        ]);

        $student->guardians()->attach($teacher->id, ['relationship' => User::ROLE_TEACHER]);

        // Teacher created an exercise
        $exercise = \App\Models\Exercise::create([
            'user_id' => $teacher->id,
            'title' => 'Latihan Nombor Asas',
            'type' => \App\Models\Exercise::TYPE_CHOICE,
            'items' => [$sign->id],
            'is_active' => true,
        ]);

        // Progress with 100.00 confidence
        SignProgress::create([
            'student_id' => $student->id,
            'sign_id' => $sign->id,
            'viewed_at' => now(),
            'practice_count' => 5,
            'best_confidence' => 100.00,
            'mastered' => true,
        ]);

        $response = $this->actingAs($student, 'student')->get(route('learn.hub'));

        $response->assertStatus(200);

        // Best confidence should show 100% (never 10000%)
        $response->assertSee('Padanan: 100%', false);
        $response->assertDontSee('10000%', false);

        // Buka Tugasan should link to the teacher exercise
        $response->assertSee('Latihan: Latihan Nombor Asas', false);
        $response->assertSee(route('quiz.exercise', $exercise), false);
        $response->assertDontSee('Hantar: Khamis', false);
        $response->assertDontSee('Tahun 2 Pintar', false);
    }

    public function test_category_overworld_path_renders_figma_nodes_and_sidebar_cards(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Cikgu Tan Mei Ling',
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);

        $cat = Category::create([
            'slug' => 'salam-ucapan',
            'name' => 'Salam & Ucapan',
            'name_en' => 'Daily Greetings',
            'description' => 'Isyarat ucapan harian',
            'icon' => 'ucapan',
            'color' => '#26b0e5',
            'sort_order' => 1,
        ]);

        $sign1 = Sign::create([
            'category_id' => $cat->id,
            'label' => 'ASSALAMUALAIKUM',
            'word' => 'Assalamualaikum',
            'meaning_en' => 'Peace be upon you',
            'instructions' => 'Angkat tangan kanan ke dahi.',
            'is_static' => false,
            'sort_order' => 1,
        ]);

        $sign2 = Sign::create([
            'category_id' => $cat->id,
            'label' => 'TERIMAKASIH',
            'word' => 'Terima Kasih',
            'meaning_en' => 'Thank you',
            'instructions' => 'Sentuh dagu dan gerak ke hadapan.',
            'is_static' => true,
            'sort_order' => 2,
        ]);

        $student = Student::create([
            'student_code' => 'ADAM-1234',
            'name' => 'Adam',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'adam',
            'stars' => 120,
            'teacher_note' => 'Fokus siapkan isyarat Terima Kasih minggu ini.',
            'teacher_note_by' => $teacher->id,
        ]);

        SignProgress::create([
            'student_id' => $student->id,
            'sign_id' => $sign1->id,
            'viewed_at' => now(),
            'practice_count' => 1,
            'best_confidence' => 0,
            'mastered' => true,
        ]);

        $response = $this->actingAs($student, 'student')->get(route('learn.category', $cat));
        $response->assertOk();

        // Hero Banner & Winding Overworld Path (Figma 1:3575)
        $response->assertSee('Kembali ke Pusat Belajar', false);
        $response->assertSee('Salam &amp; Ucapan', false);
        $response->assertSee('Laluan langkah demi langkah', false);
        $response->assertSee('1. Assalamualaikum', false);
        $response->assertSee('2. Terima Kasih', false);
        $response->assertDontSee('Dikuasai · 0%', false);
        $response->assertSee('path-pixel-cloud.svg', false);
        $response->assertSee('path-pixel-flag-start.svg', false);
        $response->assertSee('path-pixel-flag-finish.svg', false);
        $response->assertSee('kiko-pixel-happy.svg', false);
        $response->assertSee('Piala Kuiz Modul', false);

        // Sticky Right Sidebar Cards
        $response->assertSee('LANGKAH 2 DARIPADA 2', false);
        $response->assertSee('Berlatih sekarang', false);
        $response->assertSee('Peti Ganjaran Modul', false);
        $response->assertSee('Nota Cikgu Tan Mei Ling', false);
        $response->assertSee('Fokus siapkan isyarat Terima Kasih minggu ini.', false);
    }
}
