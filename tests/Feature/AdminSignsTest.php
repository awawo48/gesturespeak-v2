<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Exercise;
use App\Models\GestureSample;
use App\Models\Sign;
use App\Models\SignProgress;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSignsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $createdUploadPaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Keep local-disk tests isolated from local .env R2 credentials
        config(['filesystems.disks.r2.bucket' => null]);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdUploadPaths as $relativePath) {
            $fullPath = public_path($relativePath);
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }

        parent::tearDown();
    }

    private function fakeMp4(string $filename = 'demo.mp4'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $filename,
            "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom"
        );
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_APPROVED,
        ]);
    }

    private function createCategory(string $slug = 'ucapan', string $name = 'Ucapan', int $sortOrder = 1): Category
    {
        return Category::create([
            'slug' => $slug,
            'name' => $name,
            'name_en' => $name,
            'description' => 'Modul ujian',
            'icon' => 'book',
            'color' => '#26b0e5',
            'sort_order' => $sortOrder,
        ]);
    }

    private function createSign(Category $category, string $label, string $word, int $sortOrder = 1): Sign
    {
        return Sign::create([
            'category_id' => $category->id,
            'label' => $label,
            'word' => $word,
            'meaning_en' => $word,
            'instructions' => 'Ikuti panduan tangan.',
            'is_static' => true,
            'sort_order' => $sortOrder,
        ]);
    }

    public function test_admin_signs_page_renders_edit_and_delete_controls(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'HALO', 'Halo');

        $response = $this->actingAs($admin)->get(route('admin.signs'));

        $response->assertStatus(200);
        $response->assertSee('Edit', false);
        $response->assertSee('Padam', false);
        $response->assertSee("delete-sign-{$sign->id}", false);
        $response->assertSee(route('admin.signs.delete', $sign), false);
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('name="video"', false);
    }

    public function test_non_admin_cannot_delete_sign(): void
    {
        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'HALO', 'Halo');

        $this->delete(route('admin.signs.delete', $sign))
            ->assertRedirect(route('login'));

        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);

        $this->actingAs($teacher)
            ->delete(route('admin.signs.delete', $sign))
            ->assertRedirect(route($teacher->homeRoute()));

        $parent = User::factory()->create([
            'role' => User::ROLE_PARENT,
            'status' => User::STATUS_APPROVED,
        ]);

        $this->actingAs($parent)
            ->delete(route('admin.signs.delete', $sign))
            ->assertRedirect(route($parent->homeRoute()));

        $this->assertDatabaseHas('signs', ['id' => $sign->id]);
    }

    public function test_admin_can_delete_sign_and_cleanup_progress_and_exercises(): void
    {
        $admin = $this->createAdmin();
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);
        $student = Student::create([
            'student_code' => 'ADAM-1001',
            'name' => 'Adam',
            'age' => 7,
            'pin' => '1234',
            'avatar' => 'lion',
        ]);

        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'BUKU', 'Buku', 1);
        $otherSign = $this->createSign($cat, 'PEN', 'Pen', 2);

        $progress = SignProgress::create([
            'student_id' => $student->id,
            'sign_id' => $sign->id,
            'practice_count' => 3,
            'mastered' => true,
        ]);

        $sample = GestureSample::create([
            'label' => 'BUKU',
            'sample_type' => 'static',
            'features' => array_fill(0, 63, 0.1),
            'user_id' => $admin->id,
        ]);

        $multiExercise = Exercise::create([
            'user_id' => $teacher->id,
            'title' => 'Latihan Pelbagai',
            'type' => Exercise::TYPE_CHOICE,
            'items' => [$sign->id, $otherSign->id],
            'camera_items' => [$sign->id, $otherSign->id],
            'is_active' => true,
        ]);

        $singleExercise = Exercise::create([
            'user_id' => $teacher->id,
            'title' => 'Latihan Tunggal',
            'type' => Exercise::TYPE_CHOICE,
            'items' => [$sign->id],
            'camera_items' => [$sign->id],
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->delete(route('admin.signs.delete', $sign))
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('signs', ['id' => $sign->id]);
        $this->assertDatabaseMissing('sign_progress', ['id' => $progress->id]);
        $this->assertDatabaseHas('gesture_samples', ['id' => $sample->id]);

        $multiExercise->refresh();
        $this->assertSame([$otherSign->id], $multiExercise->items);
        $this->assertSame([$otherSign->id], $multiExercise->camera_items);
        $this->assertTrue($multiExercise->is_active);

        $singleExercise->refresh();
        $this->assertSame([], $singleExercise->items);
        $this->assertNull($singleExercise->camera_items);
        $this->assertFalse($singleExercise->is_active);
    }

    public function test_admin_can_delete_sign_and_optionally_delete_orphan_gesture_samples(): void
    {
        $admin = $this->createAdmin();
        $catOne = $this->createCategory('modul-1', 'Modul 1', 1);
        $catTwo = $this->createCategory('modul-2', 'Modul 2', 2);

        $uniqueSign = $this->createSign($catOne, 'UNIK', 'Unik', 1);
        $uniqueSample = GestureSample::create([
            'label' => 'UNIK',
            'sample_type' => 'static',
            'features' => array_fill(0, 63, 0.2),
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.signs.delete', $uniqueSign), ['delete_samples' => '1'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('signs', ['id' => $uniqueSign->id]);
        $this->assertDatabaseMissing('gesture_samples', ['id' => $uniqueSample->id]);

        $sharedSignOne = $this->createSign($catOne, 'KONGSI', 'Kongsi', 2);
        $sharedSignTwo = $this->createSign($catTwo, 'KONGSI', 'Kongsi', 1);
        $sharedSample = GestureSample::create([
            'label' => 'KONGSI',
            'sample_type' => 'static',
            'features' => array_fill(0, 63, 0.3),
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.signs.delete', $sharedSignOne), ['delete_samples' => '1'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('signs', ['id' => $sharedSignOne->id]);
        $this->assertDatabaseHas('signs', ['id' => $sharedSignTwo->id]);
        $this->assertDatabaseHas('gesture_samples', ['id' => $sharedSample->id]);
    }

    public function test_admin_can_upload_and_replace_sign_video(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'SELAMAT', 'Selamat');

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Selamat',
                'meaning_en' => 'Safe',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '1',
                'video' => $this->fakeMp4('first.mp4'),
            ])
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHas('success');

        $sign->refresh();
        $firstVideo = $sign->video;
        $this->assertNotNull($firstVideo);
        $this->assertStringStartsWith('media/videos/uploads/', $firstVideo);
        $this->assertFileExists(public_path($firstVideo));
        $this->createdUploadPaths[] = $firstVideo;

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Selamat',
                'meaning_en' => 'Safe',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '1',
                'video' => $this->fakeMp4('second.mp4'),
            ])
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHas('success');

        $sign->refresh();
        $secondVideo = $sign->video;
        $this->assertNotNull($secondVideo);
        $this->assertNotSame($firstVideo, $secondVideo);
        $this->assertFileDoesNotExist(public_path($firstVideo));
        $this->assertFileExists(public_path($secondVideo));
        $this->createdUploadPaths[] = $secondVideo;
    }

    public function test_admin_can_remove_uploaded_video_from_sign(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'TERIMA', 'Terima');

        $this->actingAs($admin)
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Terima',
                'meaning_en' => 'Thank you',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '0',
                'video' => $this->fakeMp4('terima.mp4'),
            ])
            ->assertRedirect();

        $sign->refresh();
        $uploadedVideo = $sign->video;
        $this->assertNotNull($uploadedVideo);
        $this->assertFileExists(public_path($uploadedVideo));
        $this->createdUploadPaths[] = $uploadedVideo;

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Terima',
                'meaning_en' => 'Thank you',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '0',
                'remove_video' => '1',
            ])
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHas('success');

        $sign->refresh();
        $this->assertNull($sign->video);
        $this->assertFileDoesNotExist(public_path($uploadedVideo));
    }

    public function test_removing_seeded_video_keeps_seeded_file_on_disk(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();
        $seededRelative = 'media/videos/a.mp4';
        $this->assertFileExists(public_path($seededRelative));

        $sign = Sign::create([
            'category_id' => $cat->id,
            'label' => 'A',
            'word' => 'A',
            'meaning_en' => 'A',
            'video' => $seededRelative,
            'instructions' => 'Ikuti panduan tangan.',
            'is_static' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.signs.update', $sign), [
                'word' => 'A',
                'meaning_en' => 'A',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '1',
                'remove_video' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $sign->refresh();
        $this->assertNull($sign->video);
        $this->assertFileExists(public_path($seededRelative));
    }

    public function test_admin_sign_video_upload_rejects_invalid_file_type(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'UJIAN', 'Ujian');

        $badFile = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Ujian',
                'meaning_en' => 'Test',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '1',
                'video' => $badFile,
            ])
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHasErrors('video');

        $sign->refresh();
        $this->assertNull($sign->video);
    }

    public function test_deleting_sign_removes_its_uploaded_video_file(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'PADAMVID', 'Padamvid');

        $this->actingAs($admin)
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Padamvid',
                'meaning_en' => 'Delete video',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '1',
                'video' => $this->fakeMp4('padam.mp4'),
            ])
            ->assertRedirect();

        $sign->refresh();
        $uploadedVideo = $sign->video;
        $this->assertNotNull($uploadedVideo);
        $this->assertFileExists(public_path($uploadedVideo));
        $this->createdUploadPaths[] = $uploadedVideo;

        $this->actingAs($admin)
            ->delete(route('admin.signs.delete', $sign))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('signs', ['id' => $sign->id]);
        $this->assertFileDoesNotExist(public_path($uploadedVideo));
    }

    public function test_admin_can_upload_replace_and_delete_sign_video_via_r2(): void
    {
        Storage::fake('r2');

        config([
            'filesystems.disks.r2.key' => 'test-r2-key',
            'filesystems.disks.r2.secret' => 'test-r2-secret',
            'filesystems.disks.r2.bucket' => 'signcilik-media',
            'filesystems.disks.r2.endpoint' => 'https://example.r2.cloudflarestorage.com',
            'filesystems.disks.r2.url' => 'https://pub-test.r2.dev',
        ]);

        $admin = $this->createAdmin();
        $cat = $this->createCategory();
        $sign = $this->createSign($cat, 'AWAN', 'Awan');

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Awan',
                'meaning_en' => 'Cloud',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '0',
                'video' => $this->fakeMp4('awan-1.mp4'),
            ])
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHas('success');

        $sign->refresh();
        $firstUrl = (string) $sign->video;
        $this->assertStringStartsWith('https://pub-test.r2.dev/videos/uploads/', $firstUrl);
        $this->assertTrue($sign->hasVideo());
        $this->assertSame($firstUrl, $sign->videoUrl());

        $firstKey = ltrim((string) parse_url($firstUrl, PHP_URL_PATH), '/');
        Storage::disk('r2')->assertExists($firstKey);

        // Replace video via R2 -> old R2 object deleted, new one stored
        $this->actingAs($admin)
            ->put(route('admin.signs.update', $sign), [
                'word' => 'Awan',
                'meaning_en' => 'Cloud',
                'instructions' => 'Ikuti panduan tangan.',
                'is_static' => '0',
                'video' => $this->fakeMp4('awan-2.mp4'),
            ])
            ->assertRedirect();

        $sign->refresh();
        $secondUrl = (string) $sign->video;
        $secondKey = ltrim((string) parse_url($secondUrl, PHP_URL_PATH), '/');
        $this->assertNotSame($firstUrl, $secondUrl);
        Storage::disk('r2')->assertMissing($firstKey);
        Storage::disk('r2')->assertExists($secondKey);

        // Deleting the sign removes its R2 video object
        $this->actingAs($admin)
            ->delete(route('admin.signs.delete', $sign))
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('r2')->assertMissing($secondKey);
    }

    public function test_admin_can_toggle_category_visibility(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory('modul-sembunyi', 'Modul Sembunyi', 1);
        $this->assertTrue($cat->is_active);

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->patch(route('admin.categories.toggle', $cat))
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHas('success');

        $cat->refresh();
        $this->assertFalse($cat->is_active);

        $this->actingAs($admin)
            ->get(route('admin.signs'))
            ->assertOk()
            ->assertSee('Tersembunyi', false)
            ->assertSee('Paparkan', false);

        $this->actingAs($admin)
            ->from(route('admin.signs'))
            ->patch(route('admin.categories.toggle', $cat))
            ->assertRedirect(route('admin.signs'))
            ->assertSessionHas('success');

        $cat->refresh();
        $this->assertTrue($cat->is_active);
    }

    public function test_non_admin_cannot_toggle_category_visibility(): void
    {
        $cat = $this->createCategory('modul-kawal', 'Modul Kawal', 1);

        $this->patch(route('admin.categories.toggle', $cat))
            ->assertRedirect(route('login'));

        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);

        $this->actingAs($teacher)
            ->patch(route('admin.categories.toggle', $cat))
            ->assertRedirect(route($teacher->homeRoute()));

        $this->assertTrue($cat->fresh()->is_active);
    }

    public function test_hidden_category_is_hidden_from_students_and_teacher_pickers(): void
    {
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'status' => User::STATUS_APPROVED,
        ]);

        $activeCat = $this->createCategory('modul-aktif', 'Modul Aktif', 1);
        $hiddenCat = $this->createCategory('modul-tersembunyi', 'Modul Tersembunyi', 2);
        $hiddenCat->update(['is_active' => false]);

        $activeSigns = [];
        $hiddenSigns = [];
        for ($i = 1; $i <= 4; $i++) {
            $activeSigns[] = $this->createSign($activeCat, "AKTIF{$i}", "Aktif {$i}", $i);
            $hiddenSigns[] = $this->createSign($hiddenCat, "SOROK{$i}", "Sorok {$i}", $i);
        }

        $student = Student::create([
            'student_code' => 'TEST-2026',
            'name' => 'Aina',
            'age' => 8,
            'pin' => '1234',
            'avatar' => 'aisyah',
            'assigned_category_id' => $hiddenCat->id,
        ]);
        $student->guardians()->attach($teacher->id, ['relationship' => User::ROLE_TEACHER]);

        // Student learning hub hides hiddenCat even if previously assigned
        $this->actingAs($student, 'student')
            ->get(route('learn.hub'))
            ->assertOk()
            ->assertSee('Modul Aktif', false)
            ->assertDontSee('Modul Tersembunyi', false);

        // Direct learning routes return 404 for hidden module & its signs
        $this->actingAs($student, 'student')
            ->get(route('learn.category', $hiddenCat))
            ->assertNotFound();
        $this->actingAs($student, 'student')
            ->get(route('learn.sign', [$hiddenCat, $hiddenSigns[0]]))
            ->assertNotFound();
        $this->actingAs($student, 'student')
            ->get(route('learn.complete', $hiddenCat))
            ->assertNotFound();
        $this->actingAs($student, 'student')
            ->postJson(route('learn.progress.record', $hiddenSigns[0]), ['mastered' => true])
            ->assertNotFound();

        // Quiz index & play exclude hidden module
        $this->actingAs($student, 'student')
            ->get(route('quiz.index'))
            ->assertOk()
            ->assertSee('Modul Aktif', false)
            ->assertDontSee('Modul Tersembunyi', false);
        $this->actingAs($student, 'student')
            ->get(route('quiz.play', $hiddenCat))
            ->assertNotFound();

        // Public home page counts only active modules & signs
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('1 Modul &middot; 4 Isyarat', false)
            ->assertDontSee('2 Modul', false);

        // Teacher exercise picker excludes hidden module and note assignment rejects it
        $this->actingAs($teacher, 'web')
            ->get(route('guardian.exercises.create'))
            ->assertOk()
            ->assertSee('Modul Aktif', false)
            ->assertDontSee('Modul Tersembunyi', false);

        $this->actingAs($teacher, 'web')
            ->post(route('guardian.child.note', $student), [
                'teacher_note' => 'Cuba modul ini',
                'assigned_category_id' => $hiddenCat->id,
            ])
            ->assertSessionHasErrors('assigned_category_id');
    }
}
