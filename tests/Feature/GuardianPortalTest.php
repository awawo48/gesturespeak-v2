<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Exercise;
use App\Models\Sign;
use App\Models\SignProgress;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardianPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_is_limited_to_five_children_and_sixth_is_rejected_with_bm_message(): void
    {
        $parent = User::factory()->create([
            'role' => User::ROLE_PARENT,
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        // 0-children empty state renders both action cards and PDPA banner
        $this->actingAs($parent)
            ->get(route('guardian.dashboard'))
            ->assertOk()
            ->assertSee('Belum Ada Profil Anak Dipautkan', false)
            ->assertSee('1. Daftar Anak Baharu', false)
            ->assertSee('2. Sudah Ada Kod Murid?', false)
            ->assertSee('PDPA 2010', false);

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($parent)
                ->post(route('guardian.child.store'), [
                    'name' => "Anak {$i}",
                    'age' => 7,
                    'pin' => '1234',
                    'avatar' => 'adam',
                ])
                ->assertRedirect(route('guardian.dashboard'))
                ->assertSessionHas('success');
        }

        $this->assertSame(5, $parent->students()->count());

        // 6th child via storeChild is rejected
        $this->actingAs($parent)
            ->post(route('guardian.child.store'), [
                'name' => 'Anak Keenam',
                'age' => 6,
                'pin' => '1234',
                'avatar' => 'aisyah',
            ])
            ->assertRedirect(route('guardian.dashboard'))
            ->assertSessionHas('error', 'Had maksimum 5 anak telah dipenuhi.');

        $this->assertSame(5, $parent->students()->count());

        // 6th child via linkChild is also rejected for parent
        $otherChild = Student::create([
            'student_code' => 'LAIN-9999',
            'name' => 'Murid Lain',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'adam',
        ]);

        $this->actingAs($parent)
            ->post(route('guardian.child.link'), ['student_code' => $otherChild->student_code])
            ->assertRedirect(route('guardian.dashboard'))
            ->assertSessionHas('error', 'Had maksimum 5 anak telah dipenuhi.');

        $this->assertSame(5, $parent->students()->count());

        // Dashboard shows quota pill and 5-child switcher
        $this->actingAs($parent)
            ->get(route('guardian.dashboard'))
            ->assertOk()
            ->assertSee('Had Maksimum 5 / 5 Anak', false)
            ->assertSee('5 / 5 Anak', false);
    }

    public function test_inactivity_alert_over_seven_days_shows_on_both_parent_and_teacher_dashboards(): void
    {
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
        ]);
        $parent = User::factory()->create([
            'role' => User::ROLE_PARENT,
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        $cat = Category::create([
            'slug' => 'huruf',
            'name' => 'Huruf',
            'name_en' => 'Letters',
            'description' => 'Abjad',
            'icon' => 'book',
            'color' => '#0369a1',
            'sort_order' => 1,
        ]);
        $sign = Sign::create([
            'category_id' => $cat->id,
            'label' => 'A',
            'word' => 'A',
            'meaning_en' => 'A',
            'is_static' => true,
            'sort_order' => 1,
        ]);

        $inactiveChild = Student::create([
            'student_code' => 'LAMA-1001',
            'name' => 'Hakim',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'adam',
            'created_by' => $parent->id,
        ]);
        $activeChild = Student::create([
            'student_code' => 'BARU-2002',
            'name' => 'Nadia',
            'age' => 7,
            'pin' => '1234',
            'avatar' => 'aisyah',
            'created_by' => $parent->id,
        ]);

        foreach ([$inactiveChild, $activeChild] as $student) {
            $student->guardians()->attach($parent->id, ['relationship' => User::ROLE_PARENT, 'is_auto_assigned' => false]);
            $student->guardians()->attach($teacher->id, ['relationship' => User::ROLE_TEACHER, 'is_auto_assigned' => true]);
        }

        // Hakim last practiced 10 days ago
        $oldProgress = SignProgress::create([
            'student_id' => $inactiveChild->id,
            'sign_id' => $sign->id,
            'practice_count' => 2,
            'mastered' => false,
        ]);
        SignProgress::whereKey($oldProgress->id)->update(['updated_at' => now()->subDays(10)]);

        // Nadia practiced 1 day ago
        $recentProgress = SignProgress::create([
            'student_id' => $activeChild->id,
            'sign_id' => $sign->id,
            'practice_count' => 3,
            'mastered' => true,
        ]);
        SignProgress::whereKey($recentProgress->id)->update(['updated_at' => now()->subDay()]);

        // Parent sees crisp red inactivity alert with Hakim and 10 hari
        $this->actingAs($parent)
            ->get(route('guardian.dashboard'))
            ->assertOk()
            ->assertSee('Amaran Murid Tidak Aktif &gt; 7 Hari', false)
            ->assertSee('10 hari tidak aktif', false)
            ->assertSee('Hakim', false);

        // Teacher also sees crisp red inactivity alert with Hakim and 10 hari
        $this->actingAs($teacher)
            ->get(route('guardian.dashboard'))
            ->assertOk()
            ->assertSee('Amaran Murid Tidak Aktif &gt; 7 Hari', false)
            ->assertSee('LAMA-1001', false)
            ->assertSee('10 hari', false);
    }

    public function test_unified_portal_guru_navigation_renders_across_dashboard_and_exercises_pages(): void
    {
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        $exercise = Exercise::create([
            'user_id' => $teacher->id,
            'title' => 'Latihan Minggu 1',
            'type' => Exercise::TYPE_SPELLING,
            'items' => ['BUKU', 'AYAH'],
            'is_active' => true,
        ]);

        $navLabels = ['Kelas Saya', 'Tugasan', 'Keputusan', 'Notifikasi', 'Pautkan Murid', 'Slip Kod', 'Profil'];

        $routes = [
            route('guardian.dashboard'),
            route('guardian.exercises.index'),
            route('guardian.exercises.create'),
            route('guardian.exercises.show', $exercise),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($teacher)->get($url)->assertOk();
            foreach ($navLabels as $label) {
                $response->assertSee($label, false);
            }
        }
    }

    public function test_parent_portal_has_dedicated_pages_for_every_sidebar_menu_without_redundancy(): void
    {
        $parent = User::factory()->create([
            'name' => 'Puan Nurul',
            'role' => User::ROLE_PARENT,
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        $child = Student::create([
            'student_code' => 'ADAM-1234',
            'name' => 'Adam Mikail',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'adam',
            'stars' => 120,
            'created_by' => $parent->id,
        ]);
        $child->guardians()->attach($parent->id, ['relationship' => User::ROLE_PARENT, 'is_auto_assigned' => false]);

        // 1. RINGKASAN
        $this->actingAs($parent)->get(route('guardian.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Penjaga', false)
            ->assertSee(route('guardian.reports'), false)
            ->assertSee(route('guardian.children.index'), false)
            ->assertSee(route('guardian.profile'), false)
            ->assertDontSee('id="modal-new-child"', false);

        // 2. LAPORAN (Figma Ibu Bapa 02)
        $this->actingAs($parent)->get(route('guardian.reports'))
            ->assertOk()
            ->assertSee('Laporan Kemajuan &amp; Graf', false)
            ->assertSee('Penguasaan Mengikut Unit BIM', false)
            ->assertSee('Tip Kiko Coach', false);

        // 3. ANAK-ANAK (Figma Ibu Bapa 04) + Daftar & Pautkan (Figma Ibu Bapa 03)
        $this->actingAs($parent)->get(route('guardian.children.index'))
            ->assertOk()
            ->assertSee('Urus Anak &amp; PIN', false)
            ->assertSee('Adam Mikail', false)
            ->assertSee('Ringkasan Keluarga', false);

        $this->actingAs($parent)->get(route('guardian.children.create'))
            ->assertOk()
            ->assertSee('Daftar &amp; Pautkan Anak', false)
            ->assertSee('Cipta Profil Anak Baharu', false)
            ->assertSee('Pautkan Kod Murid', false);

        // 4. PROFIL (Figma Ibu Bapa 05) + Update Profile
        $this->actingAs($parent)->get(route('guardian.profile'))
            ->assertOk()
            ->assertSee('Profil &amp; Tetapan', false)
            ->assertSee('Maklumat Penjaga', false)
            ->assertSee('Peringatan Harian', false);

        $this->actingAs($parent)->patch(route('guardian.profile.update'), [
            'name' => 'Puan Nurul Huda',
            'email' => $parent->email,
        ])->assertRedirect(route('guardian.profile'));

        $this->assertSame('Puan Nurul Huda', $parent->fresh()->name);
    }

    public function test_teacher_portal_has_dedicated_pages_for_every_sidebar_menu(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Cikgu Tan',
            'school_name' => 'SK Taman Melati',
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        $student = Student::create([
            'student_code' => 'RAYY-7890',
            'name' => 'Rayyan Hakim',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'adam',
            'stars' => 45,
        ]);
        $student->guardians()->attach($teacher->id, ['relationship' => User::ROLE_TEACHER, 'is_auto_assigned' => true]);

        // 1. Keputusan & Nota Bimbingan (Guru 04)
        $this->actingAs($teacher)->get(route('guardian.teacher.results'))
            ->assertOk()
            ->assertSee('Keputusan &amp; Nota Bimbingan', false)
            ->assertSee('Rayyan Hakim', false);

        // 2. Notifikasi Tidak Aktif > 7 Hari (Guru 06)
        $this->actingAs($teacher)->get(route('guardian.teacher.notifications'))
            ->assertOk()
            ->assertSee('Notifikasi Murid Tidak Aktif', false);

        // 3. Pautkan Kod Murid & Pertukaran (Guru 07)
        $this->actingAs($teacher)->get(route('guardian.teacher.link'))
            ->assertOk()
            ->assertSee('Pautkan Kod Murid &amp; Pertukaran Guru', false)
            ->assertSee('Mohon Pautkan Murid', false);

        // 4. Slip Kod Log Masuk Murid (Guru 05)
        $this->actingAs($teacher)->get(route('guardian.teacher.slips'))
            ->assertOk()
            ->assertSee('Slip Kod Log Masuk Murid', false)
            ->assertSee('RAYY-7890', false);

        // 5. Profil Guru + Update
        $this->actingAs($teacher)->get(route('guardian.teacher.profile'))
            ->assertOk()
            ->assertSee('Profil Guru &amp; Sekolah', false)
            ->assertSee('SK Taman Melati', false);

        $this->actingAs($teacher)->patch(route('guardian.teacher.profile.update'), [
            'name' => 'Cikgu Tan Mei Hua',
            'email' => $teacher->email,
            'school_name' => 'SK Taman Melati 2',
        ])->assertRedirect(route('guardian.teacher.profile'));

        $this->assertSame('Cikgu Tan Mei Hua', $teacher->fresh()->name);
        $this->assertSame('SK Taman Melati 2', $teacher->fresh()->school_name);
    }
}
