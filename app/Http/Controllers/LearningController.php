<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Sign;
use App\Models\SignProgress;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Child learning pipeline:
 * - Hub (Duolingo winding learning path)
 * - Missions (Misi Harian & Arked — Figma 212:1102)
 * - Profile (Profil Murid, Tukar Watak Piksel & Liga Kelas — Figma 212:1636)
 * - Category guidebook (Buku Panduan Unit — Figma 214:2)
 * - Sign practice & AI camera (Sesi Latihan & Kamera AI — Figma 212:862 + Modal 214:313)
 * - Session complete celebration (Tamat Sesi & Sambutan XP — Figma 214:376)
 */
class LearningController extends Controller
{
    public function hub(): View
    {
        $student = Auth::guard('student')->user();
        $student->load(['assignedCategory', 'teacherReviewer']);
        $teacherExercise = $student->teacherExercises()->first();
        $summary = $student->progressSummary();

        $categories = Category::active()
            ->withCount('signs')
            ->orderBy('sort_order')
            ->get();

        $categorySummary = collect($summary['categories'])->keyBy('name');
        $categories->each(function ($cat) use ($categorySummary) {
            $cat->percent = $categorySummary[$cat->name]['percent'] ?? 0;
            $cat->done = $categorySummary[$cat->name]['done'] ?? 0;
        });

        $recentProgress = $student->progress()
            ->with('sign.category')
            ->latest('updated_at')
            ->take(6)
            ->get();

        return view('learn.hub', [
            'student' => $student,
            'categories' => $categories,
            'summary' => $summary,
            'recentProgress' => $recentProgress,
            'teacherExercise' => $teacherExercise,
            'streakDays' => $this->computeStreakDays($student),
            'leagueRows' => $this->leagueStandings($student, 3),
        ]);
    }

    public function missions(): View
    {
        $student = Auth::guard('student')->user();
        $streakDays = $this->computeStreakDays($student);

        $xpTarget = 30;
        $xpNow = min($xpTarget, (int) ($student->stars ?? 0));
        $xpDone = $xpNow >= $xpTarget;

        $masteredTotal = $student->progress()->where('mastered', true)->count();
        $signTarget = 2;
        $signNow = min($signTarget, $masteredTotal);
        $signDone = $signNow >= $signTarget;

        $quizWins = $student->quizAttempts()->count();
        $quizTarget = 1;
        $quizNow = min($quizTarget, $quizWins);
        $quizDone = $quizNow >= $quizTarget;

        $dailyCompleted = (int) $xpDone + (int) $signDone + (int) $quizDone;
        $monthlyTarget = 15;
        $monthlyDone = min($monthlyTarget, $dailyCompleted + min(12, $masteredTotal + $quizWins));
        $monthlyRemaining = max(0, $monthlyTarget - $monthlyDone);

        $hoursUntilReset = max(1, (int) now()->diffInHours(now()->endOfDay()));
        $daysLeftInMonth = max(1, (int) now()->diffInDays(now()->endOfMonth()));

        return view('learn.missions', [
            'student' => $student,
            'streakDays' => $streakDays,
            'missions' => [
                [
                    'title' => "Kumpul {$xpTarget} XP",
                    'current' => $xpNow,
                    'target' => $xpTarget,
                    'percent' => (int) round(($xpNow / $xpTarget) * 100),
                    'done' => $xpDone,
                    'icon' => 'xp-kilat',
                    'tone' => 'amber',
                ],
                [
                    'title' => "Selesai {$signTarget} isyarat Kamera AI",
                    'current' => $signNow,
                    'target' => $signTarget,
                    'percent' => (int) round(($signNow / $signTarget) * 100),
                    'done' => $signDone,
                    'icon' => 'kamera-ai',
                    'tone' => 'sky',
                ],
                [
                    'title' => "Menang {$quizTarget} pusingan Kuiz",
                    'current' => $quizNow,
                    'target' => $quizTarget,
                    'percent' => (int) round(($quizNow / $quizTarget) * 100),
                    'done' => $quizDone,
                    'icon' => 'trofi',
                    'tone' => 'emerald',
                ],
            ],
            'monthlyDone' => $monthlyDone,
            'monthlyTarget' => $monthlyTarget,
            'monthlyRemaining' => $monthlyRemaining,
            'hoursUntilReset' => $hoursUntilReset,
            'daysLeftInMonth' => $daysLeftInMonth,
        ]);
    }

    public function profile(): View
    {
        $student = Auth::guard('student')->user();
        $student->load(['teacherReviewer', 'guardians']);

        $streakDays = $this->computeStreakDays($student);
        $summary = $student->progressSummary();
        $totalSigns = Sign::whereHas('category', fn ($q) => $q->where('is_active', true))->count();
        $masteredCount = $student->progress()->where('mastered', true)->count();
        $studentLevel = max(1, (int) floor(((int) ($student->stars ?? 0)) / 30) + 1);

        $leagueTier = match (true) {
            $studentLevel >= 4 => 'Liga Emas',
            $studentLevel >= 2 => 'Liga Perak',
            default => 'Liga Gangsa',
        };

        $linkedTeacher = $student->teacherReviewer
            ?? $student->guardians->first(fn ($g) => $g->role === User::ROLE_TEACHER);

        $leagueRows = $this->leagueStandings($student, 5);
        $myRankIndex = $leagueRows->search(fn ($row) => (int) $row->id === (int) $student->id);
        $myRank = $myRankIndex === false ? $leagueRows->count() : $myRankIndex + 1;
        $leader = $leagueRows->first();
        $xpToFirst = ($leader && (int) $leader->id !== (int) $student->id)
            ? max(1, ((int) $leader->stars - (int) $student->stars))
            : 0;

        // Real achievement cards matching Figma 212:1636
        $firstCat = Category::active()->withCount('signs')->orderBy('sort_order')->first();
        $firstCatDone = $firstCat
            ? $student->progress()
                ->where('mastered', true)
                ->whereHas('sign', fn ($q) => $q->where('category_id', $firstCat->id))
                ->count()
            : 0;
        $firstCatTotal = max(1, (int) ($firstCat->signs_count ?? 7));

        $aiGoal = 10;
        $aiCount = min($aiGoal, $masteredCount);

        $quizGoal = 3;
        $quizCount = min($quizGoal, $student->quizAttempts()->count());

        $achievements = [
            [
                'title' => $firstCat ? "Juara {$firstCat->name} · {$firstCatDone}/{$firstCatTotal}" : 'Juara Salam · 0/7',
                'desc' => $firstCat
                    ? "Kuasai semua {$firstCatTotal} isyarat dalam Unit {$firstCat->name}"
                    : 'Kuasai semua isyarat asas dalam Unit pertama',
                'current' => min($firstCatTotal, $firstCatDone),
                'target' => $firstCatTotal,
                'percent' => (int) round((min($firstCatTotal, $firstCatDone) / $firstCatTotal) * 100),
                'done' => $firstCatDone >= $firstCatTotal,
                'icon' => 'bintang-kuiz',
                'tone' => 'amber',
            ],
            [
                'title' => "Pengesan AI · {$aiGoal} isyarat",
                'desc' => 'Lulus pengecaman kamera AI bagi 10 isyarat berbeza',
                'current' => $aiCount,
                'target' => $aiGoal,
                'percent' => (int) round(($aiCount / $aiGoal) * 100),
                'done' => $aiCount >= $aiGoal,
                'icon' => 'kamera-ai',
                'tone' => 'sky',
            ],
            [
                'title' => "Bintang Kuiz · {$quizGoal} pusingan",
                'desc' => 'Lengkapkan 3 pusingan kuiz BIM di Pusat Kuiz',
                'current' => $quizCount,
                'target' => $quizGoal,
                'percent' => (int) round(($quizCount / $quizGoal) * 100),
                'done' => $quizCount >= $quizGoal,
                'icon' => 'trofi',
                'tone' => 'emerald',
            ],
        ];

        $completedAchievements = collect($achievements)->where('done', true)->count();
        $avatarKeys = ['adam', 'aisyah', 'mei', 'kavya', 'elvin', 'elena'];

        return view('learn.profile', [
            'student' => $student,
            'streakDays' => $streakDays,
            'summary' => $summary,
            'masteredCount' => $masteredCount,
            'totalSigns' => $totalSigns,
            'studentLevel' => $studentLevel,
            'leagueTier' => $leagueTier,
            'linkedTeacher' => $linkedTeacher,
            'leagueRows' => $leagueRows,
            'myRank' => $myRank,
            'leader' => $leader,
            'xpToFirst' => $xpToFirst,
            'achievements' => $achievements,
            'completedAchievements' => $completedAchievements,
            'avatarKeys' => $avatarKeys,
            'currentAvatarKey' => $student->pixelAvatarKey(),
        ]);
    }

    public function updateAvatar(Request $request): JsonResponse|RedirectResponse
    {
        $student = Auth::guard('student')->user();

        $data = $request->validate([
            'avatar' => ['required', 'string', Rule::in(Student::validAvatarKeys())],
        ]);

        $student->update(['avatar' => $data['avatar']]);

        $label = Student::PIXEL_AVATARS[$student->pixelAvatarKey()]['name'] ?? ucfirst($data['avatar']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'avatar' => $student->pixelAvatarKey(),
                'name' => $label,
            ]);
        }

        return redirect()
            ->route('learn.profile')
            ->with('success', "Watak piksel berjaya ditukar kepada {$label}!");
    }

    public function category(Category $category): View
    {
        abort_unless($category->is_active, 404);

        $student = Auth::guard('student')->user();
        $student->loadMissing('teacherReviewer');

        $signs = $category->signs()->get();
        $progress = $student->progress()
            ->whereIn('sign_id', $signs->pluck('id'))
            ->get()
            ->keyBy('sign_id');

        $signs->each(function ($sign) use ($progress) {
            $sign->user_progress = $progress->get($sign->id);
            $sign->is_done = $sign->user_progress && ($sign->user_progress->mastered || (! $sign->is_static && $sign->user_progress->viewed_at));
        });

        $doneCount = $signs->where('is_done', true)->count();
        $percent = $signs->count() > 0 ? (int) round(($doneCount / $signs->count()) * 100) : 0;

        return view('learn.category', [
            'student' => $student,
            'category' => $category,
            'signs' => $signs,
            'doneCount' => $doneCount,
            'percent' => $percent,
            'streakDays' => $this->computeStreakDays($student),
        ]);
    }

    public function complete(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        $student = Auth::guard('student')->user();
        $signs = $category->signs()->orderBy('sort_order')->get();
        $progress = $student->progress()
            ->whereIn('sign_id', $signs->pluck('id'))
            ->get();

        $doneCount = $progress->filter(fn ($p) => $p->mastered || $p->viewed_at)->count();
        $xpEarned = max(35, $doneCount * 10);

        $confValues = $progress
            ->pluck('best_confidence')
            ->filter(fn ($v) => (float) $v > 0)
            ->map(fn ($v) => (float) $v > 1 ? (float) $v : (float) $v * 100);

        $accuracyPct = $confValues->isNotEmpty()
            ? (int) round($confValues->avg())
            : ($doneCount > 0 ? 95 : 0);

        $elapsedSeconds = max(15, min(3599, (int) $request->query('seconds', 102)));
        $durationLabel = sprintf('%d:%02d', intdiv($elapsedSeconds, 60), $elapsedSeconds % 60);

        $streakDays = max(1, $this->computeStreakDays($student));
        $unitNumber = $category->sort_order ?: 1;

        return view('learn.complete', [
            'student' => $student,
            'category' => $category,
            'unitNumber' => $unitNumber,
            'xpEarned' => $xpEarned,
            'accuracyPct' => $accuracyPct,
            'durationLabel' => $durationLabel,
            'streakDays' => $streakDays,
            'doneCount' => $doneCount,
            'totalSigns' => $signs->count(),
        ]);
    }

    public function sign(Category $category, Sign $sign): View
    {
        abort_unless($category->is_active, 404);

        $student = Auth::guard('student')->user();

        $progress = SignProgress::firstOrCreate(
            ['student_id' => $student->id, 'sign_id' => $sign->id],
            ['viewed_at' => now()]
        );

        if (! $progress->viewed_at) {
            $progress->update(['viewed_at' => now()]);
        }

        $allSigns = $category->signs()->orderBy('sort_order')->get();
        $currentIndex = $allSigns->search(fn ($s) => $s->id === $sign->id);
        $prevSign = $currentIndex > 0 ? $allSigns[$currentIndex - 1] : null;
        $nextSign = $currentIndex < $allSigns->count() - 1 ? $allSigns[$currentIndex + 1] : null;

        return view('learn.sign', [
            'student' => $student,
            'category' => $category,
            'sign' => $sign,
            'progress' => $progress,
            'prevSign' => $prevSign,
            'nextSign' => $nextSign,
            'currentIndex' => $currentIndex + 1,
            'totalSigns' => $allSigns->count(),
        ]);
    }

    /**
     * AJAX endpoint: Called when AI camera detects a match or when child completes practice.
     */
    public function recordProgress(Request $request, Sign $sign): JsonResponse
    {
        $sign->loadMissing('category');
        abort_unless((bool) $sign->category?->is_active, 404);

        $student = Auth::guard('student')->user();

        $data = $request->validate([
            'confidence' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mastered' => ['nullable', 'boolean'],
        ]);

        $progress = SignProgress::firstOrCreate(
            ['student_id' => $student->id, 'sign_id' => $sign->id],
            ['viewed_at' => now()]
        );

        $wasMastered = $progress->mastered;
        $isMastered = $data['mastered'] ?? false;
        $confidence = $data['confidence'] ?? 0;

        $progress->practice_count++;
        if ($confidence > $progress->best_confidence) {
            $progress->best_confidence = $confidence;
        }

        $starsAwarded = 0;
        if ($isMastered && ! $wasMastered) {
            $progress->mastered = true;
            $progress->mastered_at = now();
            $starsAwarded = 3;
            $student->increment('stars', 3);
        }

        $progress->save();

        return response()->json([
            'success' => true,
            'mastered' => $progress->mastered,
            'best_confidence' => $progress->best_confidence,
            'practice_count' => $progress->practice_count,
            'stars_awarded' => $starsAwarded,
            'total_stars' => $student->fresh()->stars,
        ]);
    }

    private function computeStreakDays(Student $student): int
    {
        $activeDates = $student->progress()
            ->get()
            ->map(fn ($p) => $p->updated_at?->toDateString())
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        if ($activeDates->isEmpty()) {
            return 0;
        }

        $streakDays = 0;
        $cursor = now()->startOfDay();
        if (! $activeDates->contains($cursor->toDateString()) && $activeDates->contains($cursor->copy()->subDay()->toDateString())) {
            $cursor->subDay();
        }
        while ($activeDates->contains($cursor->toDateString())) {
            $streakDays++;
            $cursor->subDay();
        }

        return $streakDays;
    }

    /**
     * Leaderboard standings: prefers classmates under the same teacher if available,
     * falls back to top students, and always includes the active student.
     */
    private function leagueStandings(Student $student, int $limit): Collection
    {
        $teacherIds = $student->guardians()
            ->where('users.role', User::ROLE_TEACHER)
            ->pluck('users.id');

        $query = Student::query();
        if ($teacherIds->isNotEmpty()) {
            $classmates = Student::whereHas('guardians', fn ($q) => $q->whereIn('users.id', $teacherIds))
                ->orderByDesc('stars')
                ->orderBy('id')
                ->limit($limit)
                ->get();

            if ($classmates->count() > 1) {
                $rows = $classmates;
            } else {
                $rows = $query->orderByDesc('stars')->orderBy('id')->limit($limit)->get();
            }
        } else {
            $rows = $query->orderByDesc('stars')->orderBy('id')->limit($limit)->get();
        }

        if (! $rows->contains('id', $student->id)) {
            $rows = $rows->take(max(0, $limit - 1))->push($student);
        }

        return $rows->values();
    }
}
