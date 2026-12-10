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

    public function test_kid_portal_hub_renders_duolingo_learning_path_and_three_rail_cards(): void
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

        // Student Pixel avatar in sidebar & Liga + Kiko on path
        $response->assertSee('media/avatars/avatar-adam-head.svg', false);
        $response->assertSee('kiko-pixel-happy.svg', false);
        $response->assertSee('120', false);
        $response->assertSee(route('learn.missions'), false);
        $response->assertSee(route('learn.profile'), false);

        // Duolingo Learning Path (Figma 212:361)
        $response->assertSee('duo-unit-banner', false);
        $response->assertSee('UNIT 1', false);
        $response->assertSee('Ucapan Harian', false);
        $response->assertSee('PANDUAN', false);
        $response->assertSee('Tugasan cikgu', false);
        $response->assertSee('module-grid', false);

        // Exact 3 Right Sticky Rail Cards (no 4th clutter card, no hearts!)
        $response->assertSee('Misi Harian', false);
        $response->assertSee('Tugasan Cikgu Sarah', false);
        $response->assertSee('Modul Ucapan Harian', false);
        $response->assertSee('Liga Minggu Ini', false);
        $response->assertSee(route('learn.category', $catGreetings), false);

        // Verification of user requested removals:
        $response->assertDontSee('Tahun 2 Pintar', false);
        $response->assertDontSee('SK Seri Cilik', false);
        $response->assertDontSee('Hantar: Khamis', false);
        $response->assertDontSee('10000%', false);
    }

    public function test_kid_portal_hub_links_teacher_exercise_cleanly(): void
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

        $exercise = \App\Models\Exercise::create([
            'user_id' => $teacher->id,
            'title' => 'Latihan Nombor Asas',
            'type' => \App\Models\Exercise::TYPE_CHOICE,
            'items' => [$sign->id],
            'is_active' => true,
        ]);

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
        $response->assertSee('Latihan: Latihan Nombor Asas', false);
        $response->assertSee(route('quiz.exercise', $exercise), false);
        $response->assertDontSee('10000%', false);
        $response->assertDontSee('Hantar: Khamis', false);
        $response->assertDontSee('Tahun 2 Pintar', false);
    }

    public function test_category_guidebook_renders_duolingo_unit_banner_and_sidebar_cards(): void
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

        // Buku Panduan Unit (Figma 214:2)
        $response->assertSee('Kembali ke Laluan Belajar', false);
        $response->assertSee('BUKU PANDUAN UNIT', false);
        $response->assertSee('Salam &amp; Ucapan', false);
        $response->assertSee('Senarai Isyarat Utama', false);
        $response->assertSee('Assalamualaikum', false);
        $response->assertSee('Terima Kasih', false);
        $response->assertSee('1 / 2 Dikuasai', false);
        $response->assertDontSee('Dikuasai · 0%', false);
        $response->assertSee('kiko-pixel-happy.svg', false);
        $response->assertSee('Tip Kiko:', false);

        // Sticky Right Sidebar Cards (Figma 214:2)
        $response->assertSee('Mula Latihan Unit', false);
        $response->assertSee('MULA LATIHAN UNIT', false);
        $response->assertSee('Uji dengan Kamera AI', false);
        $response->assertSee('Nota Cikgu Tan Mei Ling', false);
        $response->assertSee('Fokus siapkan isyarat Terima Kasih minggu ini.', false);
    }

    public function test_student_missions_profile_avatar_update_and_session_complete_pages(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Cikgu Tan',
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);

        $cat = Category::create([
            'slug' => 'salam-ucapan',
            'name' => 'Salam & Ucapan',
            'name_en' => 'Greetings',
            'description' => 'Frasa harian',
            'icon' => 'ucapan',
            'color' => '#15803d',
            'sort_order' => 1,
        ]);

        $sign = Sign::create([
            'category_id' => $cat->id,
            'label' => 'TERIMAKASIH',
            'word' => 'Terima Kasih',
            'meaning_en' => 'Thank you',
            'instructions' => 'Sentuh dagu dan gerak ke hadapan.',
            'is_static' => true,
            'sort_order' => 1,
        ]);

        $student = Student::create([
            'student_code' => 'ADAM-1234',
            'name' => 'Adam Mikail',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'adam',
            'stars' => 120,
            'teacher_note_by' => $teacher->id,
        ]);

        SignProgress::create([
            'student_id' => $student->id,
            'sign_id' => $sign->id,
            'viewed_at' => now(),
            'practice_count' => 2,
            'best_confidence' => 96,
            'mastered' => true,
        ]);

        // 1. Misi Harian & Arked (Figma 212:1102)
        $missionsResp = $this->actingAs($student, 'student')->get(route('learn.missions'));
        $missionsResp->assertOk();
        $missionsResp->assertSee('CABARAN BULANAN', false);
        $missionsResp->assertSee('Misi Bulan Ini', false);
        $missionsResp->assertSee('Misi Harian', false);
        $missionsResp->assertSee('Penembak Buih Bintang', false);
        $missionsResp->assertSee('Peti Ganjaran Mingguan', false);

        // 2. Profil Murid & Liga (Figma 212:1636)
        $profileResp = $this->actingAs($student, 'student')->get(route('learn.profile'));
        $profileResp->assertOk();
        $profileResp->assertSee('Adam Mikail', false);
        $profileResp->assertSee('ADAM-1234', false);
        $profileResp->assertSee('Pilih Watak Piksel', false);
        $profileResp->assertSee('Pencapaian', false);
        $profileResp->assertSee('Liga Kelas', false);
        $profileResp->assertSee('Zon Naik Liga', false);

        // 3. Interactive Pixel Avatar Picker saves to DB
        $patchResp = $this->actingAs($student, 'student')
            ->patch(route('learn.profile.avatar'), ['avatar' => 'aisyah']);
        $patchResp->assertRedirect(route('learn.profile'));
        $this->assertSame('aisyah', $student->fresh()->avatar);

        // 4. Sesi Latihan includes Camera Permission Modal (Figma 214:313) & links last sign to learn.complete
        $signResp = $this->actingAs($student, 'student')->get(route('learn.sign', [$cat, $sign]));
        $signResp->assertOk();
        $signResp->assertSee('Aktifkan Kamera AI untuk latihan langsung', false);
        $signResp->assertSee('BENARKAN KAMERA', false);
        $signResp->assertSee(route('learn.complete', $cat), false);

        // 5. Tamat Sesi & Sambutan XP (Figma 214:376)
        $completeResp = $this->actingAs($student, 'student')->get(route('learn.complete', $cat));
        $completeResp->assertOk();
        $completeResp->assertSee('Sesi Selesai! Hebat, Adam Mikail!', false);
        $completeResp->assertSee('JUMLAH XP', false);
        $completeResp->assertSee('KETEPATAN', false);
        $completeResp->assertSee('MASA', false);
        $completeResp->assertSee('96%', false);
        $completeResp->assertSee('ULANG KAJI', false);
    }
}
