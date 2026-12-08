<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\TeacherAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherQuotaAndAutoLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_parents_can_create_student_accounts_and_teachers_are_forbidden(): void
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

        $this->actingAs($teacher)
            ->get(route('guardian.dashboard'))
            ->assertOk()
            ->assertDontSee('modal-new-child', false)
            ->assertDontSee('Daftar Murid Kelas', false)
            ->assertSee('Pautkan Kod Murid', false);

        $this->actingAs($teacher)
            ->post(route('guardian.child.store'), [
                'name' => 'Aiman',
                'age' => 7,
                'pin' => '1234',
                'avatar' => 'lion',
            ])
            ->assertForbidden();

        $this->assertSame(0, Student::count());

        $this->actingAs($parent)
            ->get(route('guardian.dashboard'))
            ->assertOk()
            ->assertSee('modal-new-child', false)
            ->assertSee('Tambah Anak', false);

        $this->actingAs($parent)
            ->post(route('guardian.child.store'), [
                'name' => 'Aiman',
                'age' => 7,
                'pin' => '1234',
                'avatar' => 'lion',
            ])
            ->assertRedirect(route('guardian.dashboard'));

        $student = Student::first();
        $this->assertNotNull($student);
        $this->assertSame($parent->id, $student->created_by);
        $this->assertTrue($student->guardians()->whereKey($parent->id)->exists());
        $this->assertTrue($student->guardians()->whereKey($teacher->id)->exists());
    }

    public function test_new_students_are_auto_linked_and_balanced_across_all_approved_teachers(): void
    {
        $t1 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $t2 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $t3 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $pending = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_PENDING]);
        $rejected = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_REJECTED]);

        $parent = User::factory()->create(['role' => User::ROLE_PARENT, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);

        for ($i = 1; $i <= 6; $i++) {
            $this->actingAs($parent)
                ->post(route('guardian.child.store'), [
                    'name' => "Murid {$i}",
                    'age' => 7,
                    'pin' => '1234',
                    'avatar' => 'lion',
                ])
                ->assertRedirect(route('guardian.dashboard'));
        }

        $this->assertSame(2, $t1->students()->count());
        $this->assertSame(2, $t2->students()->count());
        $this->assertSame(2, $t3->students()->count());
        $this->assertSame(0, $pending->students()->count());
        $this->assertSame(0, $rejected->students()->count());
    }

    public function test_teacher_registration_and_approval_respect_configurable_max_teacher_limit(): void
    {
        $service = app(TeacherAssignmentService::class);
        $this->assertSame(5, $service->getMaxTeachers());

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);

        $this->actingAs($admin)
            ->patch(route('admin.settings.teacher_limit'), ['max_teachers' => 2])
            ->assertRedirect();

        $this->assertSame(2, $service->getMaxTeachers());

        User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $pendingTeacher = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_PENDING]);

        // Admin cannot approve a 3rd teacher while limit is 2.
        $this->actingAs($admin)
            ->patch(route('admin.users.approve', $pendingTeacher))
            ->assertSessionHas('error');

        $this->assertTrue($pendingTeacher->fresh()->isPending());

        // Public register page shows quota full and blocks new teacher sign-ups.
        auth()->logout();

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Kuota guru penuh', false);

        $this->post(route('register'), [
            'name' => 'Cikgu Baru',
            'email' => 'cikgubaru@example.com',
            'role' => User::ROLE_TEACHER,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'cikgubaru@example.com']);

        // Parents can still register even when teacher quota is full.
        $this->post(route('register'), [
            'name' => 'Ibu Baru',
            'email' => 'ibubaru@example.com',
            'role' => User::ROLE_PARENT,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('guardian.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'ibubaru@example.com', 'role' => User::ROLE_PARENT]);

        // Raising the limit allows approving the pending teacher.
        $this->actingAs($admin)
            ->patch(route('admin.settings.teacher_limit'), ['max_teachers' => 3])
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.users.approve', $pendingTeacher))
            ->assertSessionHas('success');

        $this->assertTrue($pendingTeacher->fresh()->isApproved());
    }

    public function test_approving_rejecting_and_deleting_teachers_auto_rebalances_students(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
        $parent = User::factory()->create(['role' => User::ROLE_PARENT, 'status' => User::STATUS_APPROVED]);
        $t1 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $t2 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_PENDING]);
        $t3 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_PENDING]);

        for ($i = 1; $i <= 4; $i++) {
            $this->actingAs($parent)->post(route('guardian.child.store'), [
                'name' => "Anak {$i}",
                'age' => 6,
                'pin' => '1111',
                'avatar' => 'panda',
            ]);
        }

        $this->assertSame(4, $t1->students()->count());

        // Approving T2 rebalances 4 students -> 2 each.
        $this->actingAs($admin)->patch(route('admin.users.approve', $t2));
        $this->assertSame(2, $t1->students()->count());
        $this->assertSame(2, $t2->students()->count());

        // Approving T3 rebalances 4 students -> max - min <= 1 (2, 1, 1).
        $this->actingAs($admin)->patch(route('admin.users.approve', $t3));
        $counts = [$t1->students()->count(), $t2->students()->count(), $t3->students()->count()];
        $this->assertSame(4, array_sum($counts));
        $this->assertLessThanOrEqual(1, max($counts) - min($counts));

        // Rejecting T3 detaches T3 and rebalances across T1 & T2 -> 2 each.
        $this->actingAs($admin)->patch(route('admin.users.reject', $t3));
        $this->assertSame(0, $t3->students()->count());
        $this->assertSame(2, $t1->students()->count());
        $this->assertSame(2, $t2->students()->count());

        // Deleting T2 moves all remaining students to T1 -> 4 students.
        $this->actingAs($admin)->delete(route('admin.users.delete', $t2));
        $this->assertSame(4, $t1->students()->count());
    }

    public function test_teacher_can_take_over_student_by_code_replacing_auto_linked_teacher_and_rebalance_preserves_it(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
        $parent = User::factory()->create(['role' => User::ROLE_PARENT, 'status' => User::STATUS_APPROVED]);
        $t1 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $t2 = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);

        $this->actingAs($parent)->post(route('guardian.child.store'), [
            'name' => 'Sara',
            'age' => 7,
            'pin' => '1234',
            'avatar' => 'cat',
        ]);
        $this->actingAs($parent)->post(route('guardian.child.store'), [
            'name' => 'Zaki',
            'age' => 8,
            'pin' => '5678',
            'avatar' => 'dog',
        ]);

        $sara = Student::where('name', 'Sara')->firstOrFail();
        $this->assertTrue($sara->guardians()->whereKey($t1->id)->exists());
        $this->assertFalse($sara->guardians()->whereKey($t2->id)->exists());

        // Teacher 2 enters Sara's Student Code -> becomes Sara's new teacher, Teacher 1 is replaced.
        $this->actingAs($t2)
            ->post(route('guardian.child.link'), ['student_code' => $sara->student_code])
            ->assertRedirect(route('guardian.dashboard'))
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'dipindahkan daripada '.$t1->name));

        $this->assertFalse($sara->guardians()->whereKey($t1->id)->exists());
        $this->assertTrue($sara->guardians()->whereKey($t2->id)->exists());
        $this->assertTrue($sara->guardians()->whereKey($parent->id)->exists(), 'Parent link must be kept.');
        $this->assertSame(1, $sara->guardians()->where('users.role', User::ROLE_TEACHER)->count());

        $pivot = $sara->guardians()->whereKey($t2->id)->first()->pivot;
        $this->assertFalse((bool) $pivot->is_auto_assigned);

        // Rebalance must not move Sara away from her manually chosen teacher.
        $this->actingAs($admin)->post(route('admin.teachers.rebalance'))->assertSessionHas('success');
        $sara->refresh();
        $this->assertTrue($sara->guardians()->whereKey($t2->id)->exists());
        $this->assertFalse($sara->guardians()->whereKey($t1->id)->exists());
    }

    public function test_students_created_before_any_teacher_exists_are_auto_linked_when_first_teacher_is_approved(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
        $parent = User::factory()->create(['role' => User::ROLE_PARENT, 'status' => User::STATUS_APPROVED]);
        $pendingTeacher = User::factory()->create(['role' => User::ROLE_TEACHER, 'status' => User::STATUS_PENDING]);

        for ($i = 1; $i <= 2; $i++) {
            $this->actingAs($parent)->post(route('guardian.child.store'), [
                'name' => "Awal {$i}",
                'age' => 7,
                'pin' => '1234',
                'avatar' => 'lion',
            ])->assertRedirect(route('guardian.dashboard'));
        }

        $this->assertSame(0, $pendingTeacher->students()->count());

        $this->actingAs($admin)->patch(route('admin.users.approve', $pendingTeacher));

        $this->assertSame(2, $pendingTeacher->students()->count());
    }
}
