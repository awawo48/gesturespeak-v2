<?php

namespace App\Services;

use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manages the system-wide teacher quota, automatic student-to-teacher linking,
 * and balanced distribution of students across all approved teachers.
 */
class TeacherAssignmentService
{
    public const SETTING_MAX_TEACHERS = 'max_teachers';

    public const DEFAULT_MAX_TEACHERS = 5;

    public function getMaxTeachers(): int
    {
        return max(1, SystemSetting::getInt(self::SETTING_MAX_TEACHERS, self::DEFAULT_MAX_TEACHERS));
    }

    public function setMaxTeachers(int $limit): void
    {
        SystemSetting::setValue(self::SETTING_MAX_TEACHERS, max(1, $limit));
    }

    public function approvedTeacherCount(): int
    {
        return User::approvedTeachers()->count();
    }

    public function remainingTeacherSlots(): int
    {
        return max(0, $this->getMaxTeachers() - $this->approvedTeacherCount());
    }

    public function isTeacherLimitReached(): bool
    {
        return $this->approvedTeacherCount() >= $this->getMaxTeachers();
    }

    /**
     * Approved teachers ordered by student count (ascending) and ID (ascending).
     *
     * @return Collection<int, User>
     */
    public function teacherDistribution(): Collection
    {
        return User::approvedTeachers()
            ->withCount('students')
            ->orderBy('students_count')
            ->orderBy('id')
            ->get();
    }

    /**
     * Count students currently without any approved teacher linked.
     */
    public function unassignedStudentsCount(): int
    {
        $approvedTeacherIds = User::approvedTeachers()->pluck('id');

        if ($approvedTeacherIds->isEmpty()) {
            return Student::count();
        }

        return Student::whereDoesntHave('guardians', function ($q) use ($approvedTeacherIds) {
            $q->whereIn('users.id', $approvedTeacherIds);
        })->count();
    }

    /**
     * Auto-link a student to the approved teacher with the fewest students.
     * Returns the assigned teacher, or null if no approved teacher exists yet.
     */
    public function assignTeacherToStudent(Student $student): ?User
    {
        return DB::transaction(function () use ($student) {
            $existingTeacher = $student->guardians()
                ->approvedTeachers()
                ->orderBy('users.id')
                ->first();

            if ($existingTeacher) {
                return $existingTeacher;
            }

            $teacher = User::approvedTeachers()
                ->withCount('students')
                ->orderBy('students_count')
                ->orderBy('id')
                ->first();

            if (! $teacher) {
                return null;
            }

            $student->guardians()->syncWithoutDetaching([
                $teacher->id => [
                    'relationship' => User::ROLE_TEACHER,
                    'is_auto_assigned' => true,
                ],
            ]);

            return $teacher;
        });
    }

    /**
     * Teacher takes over a student via Student Code (alternative to auto-link):
     * removes the student's current teacher link(s) and links $teacher instead.
     * The new link is manual (is_auto_assigned = false) so rebalancing never moves it.
     *
     * @return Collection<int, User> the previous teachers that were replaced
     */
    public function transferStudentToTeacher(Student $student, User $teacher): Collection
    {
        return DB::transaction(function () use ($student, $teacher) {
            $previousTeachers = $student->guardians()
                ->wherePivot('relationship', User::ROLE_TEACHER)
                ->where('users.id', '!=', $teacher->id)
                ->get();

            if ($previousTeachers->isNotEmpty()) {
                $student->guardians()->detach($previousTeachers->modelKeys());
            }

            $student->guardians()->syncWithoutDetaching([
                $teacher->id => [
                    'relationship' => User::ROLE_TEACHER,
                    'is_auto_assigned' => false,
                ],
            ]);

            return $previousTeachers;
        });
    }

    /**
     * Ensure every student has an approved teacher (if any exist) and balance
     * auto-assigned students across all approved teachers so loads differ by at most 1.
     * Manual code-linked teacher relationships (is_auto_assigned = false) are preserved.
     *
     * @return array{teachers: int, assigned: int, moved: int}
     */
    public function rebalanceStudents(): array
    {
        return DB::transaction(function () {
            $teacherIds = User::approvedTeachers()
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($teacherIds)) {
                return ['teachers' => 0, 'assigned' => 0, 'moved' => 0];
            }

            // Detach any stale teacher links belonging to non-approved (pending/rejected) teachers.
            DB::table('student_guardians')
                ->where('relationship', User::ROLE_TEACHER)
                ->whereNotIn('user_id', $teacherIds)
                ->delete();

            // Build current total student count per approved teacher.
            $rawCounts = DB::table('student_guardians')
                ->selectRaw('user_id, COUNT(*) as total')
                ->whereIn('user_id', $teacherIds)
                ->groupBy('user_id')
                ->pluck('total', 'user_id');

            $loads = [];
            foreach ($teacherIds as $tid) {
                $loads[$tid] = (int) ($rawCounts[$tid] ?? 0);
            }

            $assigned = 0;
            $moved = 0;
            $now = now();

            // Pass 1: Assign any student that has no approved teacher yet.
            $linkedStudentIds = DB::table('student_guardians')
                ->whereIn('user_id', $teacherIds)
                ->distinct()
                ->pluck('student_id')
                ->all();

            $unassignedStudentIds = Student::query()
                ->when(! empty($linkedStudentIds), fn ($q) => $q->whereNotIn('id', $linkedStudentIds))
                ->orderBy('id')
                ->pluck('id')
                ->all();

            foreach ($unassignedStudentIds as $studentId) {
                $targetTeacherId = $this->pickLeastLoadedTeacherId($loads);

                DB::table('student_guardians')->insert([
                    'student_id' => $studentId,
                    'user_id' => $targetTeacherId,
                    'relationship' => User::ROLE_TEACHER,
                    'is_auto_assigned' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $loads[$targetTeacherId]++;
                $assigned++;
            }

            // Pass 2: Move auto-assigned students from overloaded to underloaded teachers until balanced.
            $exhaustedPairs = [];

            while (count($loads) > 1) {
                $candidatePair = $this->pickBestTransferPair($loads, $exhaustedPairs);

                if ($candidatePair === null) {
                    break;
                }

                [$fromTeacherId, $toTeacherId] = $candidatePair;

                $toTeacherStudentIds = DB::table('student_guardians')
                    ->where('user_id', $toTeacherId)
                    ->pluck('student_id')
                    ->all();

                $movableLink = DB::table('student_guardians')
                    ->where('user_id', $fromTeacherId)
                    ->where('relationship', User::ROLE_TEACHER)
                    ->where('is_auto_assigned', true)
                    ->when(! empty($toTeacherStudentIds), fn ($q) => $q->whereNotIn('student_id', $toTeacherStudentIds))
                    ->orderByDesc('student_id')
                    ->first();

                if (! $movableLink) {
                    $exhaustedPairs["{$fromTeacherId}:{$toTeacherId}"] = true;
                    continue;
                }

                DB::table('student_guardians')
                    ->where('id', $movableLink->id)
                    ->update([
                        'user_id' => $toTeacherId,
                        'updated_at' => $now,
                    ]);

                $loads[$fromTeacherId]--;
                $loads[$toTeacherId]++;
                $moved++;
            }

            return [
                'teachers' => count($teacherIds),
                'assigned' => $assigned,
                'moved' => $moved,
            ];
        });
    }

    /**
     * @param  array<int, int>  $loads
     */
    private function pickLeastLoadedTeacherId(array $loads): int
    {
        $bestId = null;
        $bestLoad = PHP_INT_MAX;

        foreach ($loads as $teacherId => $load) {
            if ($load < $bestLoad || ($load === $bestLoad && ($bestId === null || $teacherId < $bestId))) {
                $bestLoad = $load;
                $bestId = $teacherId;
            }
        }

        return (int) $bestId;
    }

    /**
     * Find the (fromTeacherId, toTeacherId) pair with the largest load gap > 1
     * that has not yet been marked exhausted.
     *
     * @param  array<int, int>  $loads
     * @param  array<string, bool>  $exhaustedPairs
     * @return array{0: int, 1: int}|null
     */
    private function pickBestTransferPair(array $loads, array $exhaustedPairs): ?array
    {
        $bestPair = null;
        $bestGap = 1; // Only transfer when gap > 1

        foreach ($loads as $fromId => $fromLoad) {
            foreach ($loads as $toId => $toLoad) {
                if ($fromId === $toId) {
                    continue;
                }

                $gap = $fromLoad - $toLoad;
                if ($gap <= 1) {
                    continue;
                }

                if (isset($exhaustedPairs["{$fromId}:{$toId}"])) {
                    continue;
                }

                $isBetter = $gap > $bestGap
                    || ($gap === $bestGap && $bestPair !== null && (
                        $fromLoad > $loads[$bestPair[0]]
                        || ($fromLoad === $loads[$bestPair[0]] && $toId < $bestPair[1])
                        || ($fromLoad === $loads[$bestPair[0]] && $toId === $bestPair[1] && $fromId > $bestPair[0])
                    ));

                if ($bestPair === null || $isBetter) {
                    $bestGap = $gap;
                    $bestPair = [(int) $fromId, (int) $toId];
                }
            }
        }

        return $bestPair;
    }
}
