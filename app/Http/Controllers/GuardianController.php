<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\GameAttempt;
use App\Models\QuizAttempt;
use App\Models\SignProgress;
use App\Models\Student;
use App\Models\StudentTransferRequest;
use App\Models\User;
use App\Services\TeacherAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Parent / Teacher dashboard:
 * - Parent : creates up to 5 child profiles (auto-linked to a balanced teacher), links by Student Code,
 *            sees teacher notes/homework, manages child profile & resets PIN.
 * - Teacher: receives auto-linked students evenly balanced across teachers. As an alternative, may request
 *            to take over a student by Student Code (requires Admin approval before replacing the current
 *            teacher; once approved, rebalance won't move it), views class analytics, writes feedback notes
 *            & assigns homework.
 * - Only parents may create student profiles; only the creator (or Admin) may delete them permanently.
 */
class GuardianController extends Controller
{
    public const MAX_CHILDREN_PER_PARENT = 5;

    public const INACTIVITY_DAYS_THRESHOLD = 7;

    public function __construct(private readonly TeacherAssignmentService $teacherAssignment) {}
    /** Waiting page for teachers not yet approved by Admin. */
    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isApproved()) {
            return redirect()->route('guardian.dashboard');
        }

        return view('guardian.pending', ['user' => $user]);
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->input('search', ''));
        $sort = $request->input('sort', 'name');

        $cutoff = now()->subDays(self::INACTIVITY_DAYS_THRESHOLD);

        $children = $user->students()
            ->with(['guardians:id,name,role', 'assignedCategory:id,name,icon,color', 'teacherReviewer:id,name'])
            ->withCount(['progress as mastered_count' => fn ($q) => $q->where('mastered', true)])
            ->withCount('quizAttempts')
            ->withMax('progress as last_progress_at', 'updated_at')
            ->withMax('quizAttempts as last_quiz_at', 'created_at')
            ->withMax('exerciseAttempts as last_exercise_at', 'created_at')
            ->withMax('gameAttempts as last_game_at', 'created_at')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('name', 'like', "%{$search}%")
                        ->orWhere('student_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get()
            ->map(function (Student $child) use ($cutoff) {
                $child->summary = $child->progressSummary();
                $latestActivity = collect([
                    $child->last_progress_at,
                    $child->last_quiz_at,
                    $child->last_exercise_at,
                    $child->last_game_at,
                ])->filter()->map(fn ($ts) => Carbon::parse($ts))->max();

                $child->last_active = $latestActivity;
                $activityRef = $latestActivity ?? $child->created_at;
                $child->inactive_days = $activityRef ? (int) $activityRef->diffInDays(now()) : 0;
                $child->is_inactive = $activityRef ? $activityRef->lt($cutoff) : true;

                $child->has_parent = $child->guardians->contains(fn ($g) => $g->role === User::ROLE_PARENT);
                $child->has_teacher = $child->guardians->contains(fn ($g) => $g->role === User::ROLE_TEACHER);
                $child->linked_teachers = $child->guardians->where('role', User::ROLE_TEACHER)->values();

                return $child;
            });

        $studentIds = $children->pluck('id');

        // Preload quiz average per student in one query
        $quizByStudent = $studentIds->isNotEmpty()
            ? QuizAttempt::whereIn('student_id', $studentIds)
                ->get(['student_id', 'score', 'total'])
                ->groupBy('student_id')
            : collect();

        $children->each(function (Student $child) use ($quizByStudent) {
            $attempts = $quizByStudent->get($child->id, collect());
            $child->quiz_avg_pct = $attempts->isNotEmpty()
                ? (int) round($attempts->avg(fn ($a) => $a->total > 0 ? ($a->score / $a->total) * 100 : 0))
                : null;
        });

        // Parent-specific 7-day weekly bar chart, streak days & recent activity feed
        if ($user->isParent() && $studentIds->isNotEmpty()) {
            $since7 = now()->subDays(6)->startOfDay();
            $since14 = now()->subDays(13)->startOfDay();
            $dayNames = ['Aha', 'Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab'];

            $recentProgress = SignProgress::with('sign:id,word,category_id')
                ->whereIn('student_id', $studentIds)
                ->where('updated_at', '>=', $since14)
                ->latest('updated_at')
                ->get(['id', 'student_id', 'sign_id', 'mastered', 'practice_count', 'updated_at'])
                ->groupBy('student_id');

            $recentQuizzes = QuizAttempt::with('category:id,name')
                ->whereIn('student_id', $studentIds)
                ->where('created_at', '>=', $since14)
                ->latest('created_at')
                ->get(['id', 'student_id', 'category_id', 'score', 'total', 'stars', 'created_at'])
                ->groupBy('student_id');

            $recentExercises = ExerciseAttempt::whereIn('student_id', $studentIds)
                ->where('created_at', '>=', $since14)
                ->get(['student_id', 'created_at'])
                ->groupBy('student_id');

            $recentGames = GameAttempt::whereIn('student_id', $studentIds)
                ->where('created_at', '>=', $since14)
                ->get(['student_id', 'created_at'])
                ->groupBy('student_id');

            $children->each(function (Student $child) use (
                $dayNames,
                $recentProgress,
                $recentQuizzes,
                $recentExercises,
                $recentGames
            ) {
                $dates = [];
                for ($d = 13; $d >= 0; $d--) {
                    $dates[now()->subDays($d)->format('Y-m-d')] = 0;
                }

                $pRows = $recentProgress->get($child->id, collect());
                $qRows = $recentQuizzes->get($child->id, collect());
                $eRows = $recentExercises->get($child->id, collect());
                $gRows = $recentGames->get($child->id, collect());

                foreach ($pRows as $r) {
                    $k = $r->updated_at?->format('Y-m-d');
                    if ($k && array_key_exists($k, $dates)) {
                        $dates[$k]++;
                    }
                }
                foreach ($qRows as $r) {
                    $k = $r->created_at?->format('Y-m-d');
                    if ($k && array_key_exists($k, $dates)) {
                        $dates[$k]++;
                    }
                }
                foreach ($eRows as $r) {
                    $k = $r->created_at?->format('Y-m-d');
                    if ($k && array_key_exists($k, $dates)) {
                        $dates[$k]++;
                    }
                }
                foreach ($gRows as $r) {
                    $k = $r->created_at?->format('Y-m-d');
                    if ($k && array_key_exists($k, $dates)) {
                        $dates[$k]++;
                    }
                }

                // Streak: consecutive active days ending today (or yesterday if not practiced yet today)
                $streak = 0;
                $startOffset = ($dates[now()->format('Y-m-d')] ?? 0) > 0 ? 0 : 1;
                for ($d = $startOffset; $d < 14; $d++) {
                    $k = now()->subDays($d)->format('Y-m-d');
                    if (($dates[$k] ?? 0) > 0) {
                        $streak++;
                    } else {
                        break;
                    }
                }
                $child->streak_days = $streak;

                // Last 7 days bar chart
                $weekDays = [];
                $maxCount = 1;
                for ($d = 6; $d >= 0; $d--) {
                    $dt = now()->subDays($d);
                    $k = $dt->format('Y-m-d');
                    $cnt = $dates[$k] ?? 0;
                    if ($cnt > $maxCount) {
                        $maxCount = $cnt;
                    }
                    $weekDays[] = [
                        'date' => $k,
                        'label' => $dayNames[$dt->dayOfWeek],
                        'count' => $cnt,
                        'is_today' => $d === 0,
                    ];
                }
                $child->weekly_bars = array_map(function (array $bar) use ($maxCount) {
                    $bar['pct'] = $bar['count'] > 0 ? max(16, (int) round(($bar['count'] / $maxCount) * 100)) : 8;

                    return $bar;
                }, $weekDays);

                // Merge top 4 recent activity items
                $feed = collect();
                foreach ($pRows->take(4) as $p) {
                    $feed->push([
                        'ts' => $p->updated_at,
                        'title' => $p->sign ? 'Isyarat "'.$p->sign->word.'"' : 'Latihan Isyarat BIM',
                        'meta' => $p->mastered ? 'Berjaya dikuasai' : 'Dilatih '.$p->practice_count.' kali',
                        'badge' => $p->mastered ? 'Dikuasai' : 'Latihan',
                        'tone' => $p->mastered ? 'green' : 'sky',
                        'icon' => $p->mastered ? 'buku' : 'kamera-ai',
                    ]);
                }
                foreach ($qRows->take(4) as $q) {
                    $feed->push([
                        'ts' => $q->created_at,
                        'title' => 'Kuiz '.($q->category?->name ?? 'BIM'),
                        'meta' => "Skor {$q->score}/{$q->total} · {$q->stars} bintang",
                        'badge' => '+'.($q->stars * 10).' XP',
                        'tone' => 'gold',
                        'icon' => 'bintang-kuiz',
                    ]);
                }

                $child->recent_activities = $feed
                    ->sortByDesc(fn ($item) => $item['ts']?->timestamp ?? 0)
                    ->take(4)
                    ->values();
            });
        }

        $children = match ($sort) {
            'stars' => $children->sortByDesc('stars')->values(),
            'progress' => $children->sortByDesc(fn ($c) => $c->summary['overall'])->values(),
            'progress_low' => $children->sortBy(fn ($c) => $c->summary['overall'])->values(),
            default => $children,
        };

        $inactiveStudents = $children
            ->filter(fn (Student $c) => $c->is_inactive)
            ->sortByDesc('inactive_days')
            ->values();

        // Class analytics, active exercises & pending transfer requests (teacher view)
        $classStats = null;
        $pendingTransferRequests = collect();
        $activeExercises = collect();
        if ($user->isTeacher()) {
            $count = $children->count();
            $top = $children->sortByDesc(fn ($c) => $c->summary['overall'])->first();
            $withQuiz = $children->filter(fn ($c) => $c->quiz_avg_pct !== null);
            $classStats = [
                'total' => $count,
                'active_this_week' => $children->filter(fn ($c) => ! $c->is_inactive)->count(),
                'average' => $count ? (int) round($children->avg(fn ($c) => $c->summary['overall'])) : 0,
                'quiz_average' => $withQuiz->isNotEmpty() ? (int) round($withQuiz->avg('quiz_avg_pct')) : null,
                'top' => $top,
                'needs_help' => $children->filter(fn ($c) => $c->summary['overall'] < 30)->count(),
                'without_parent' => $children->where('has_parent', false)->count(),
            ];

            $pendingTransferRequests = StudentTransferRequest::pending()
                ->where('to_teacher_id', $user->id)
                ->with(['student:id,name,student_code', 'fromTeacher:id,name'])
                ->latest()
                ->get();

            $activeExercises = Exercise::where('user_id', $user->id)
                ->where('is_active', true)
                ->withCount('attempts')
                ->latest()
                ->take(4)
                ->get();
        }

        return view('guardian.dashboard', [
            'children' => $children,
            'inactiveStudents' => $inactiveStudents,
            'maxChildren' => self::MAX_CHILDREN_PER_PARENT,
            'avatars' => Student::PIXEL_AVATARS,
            'classStats' => $classStats,
            'pendingTransferRequests' => $pendingTransferRequests,
            'activeExercises' => $activeExercises,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function storeChild(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isParent(), 403, 'Hanya ibu bapa boleh mencipta akaun murid.');

        if ($user->students()->count() >= self::MAX_CHILDREN_PER_PARENT) {
            return redirect()->route('guardian.dashboard')
                ->with('error', 'Had maksimum 5 anak telah dipenuhi.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'age' => ['nullable', 'integer', 'min:2', 'max:18'],
            'pin' => ['required', 'digits:4'],
            'avatar' => ['required', Rule::in(Student::validAvatarKeys())],
        ]);

        $child = Student::create([
            ...$data,
            'student_code' => Student::generateCode($data['name']),
            'created_by' => $user->id,
        ]);

        $child->guardians()->attach($user->id, [
            'relationship' => User::ROLE_PARENT,
            'is_auto_assigned' => false,
        ]);

        $assignedTeacher = $this->teacherAssignment->assignTeacherToStudent($child);

        $teacherMessage = $assignedTeacher
            ? "Akaun murid dipautkan secara automatik dengan {$assignedTeacher->name}."
            : 'Murid akan dipautkan kepada guru secara automatik apabila guru diluluskan.';

        return redirect()->route('guardian.dashboard')
            ->with('success', "{$child->name} berjaya ditambah! Kod Murid: {$child->student_code}. {$teacherMessage}");
    }

    public function linkChild(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_code' => ['required', 'string', 'max:12'],
        ]);

        $code = Str::upper(trim($data['student_code']));
        $child = Student::where('student_code', $code)->first();

        if (! $child) {
            return back()->withErrors(['student_code' => "Tiada murid dijumpai dengan kod {$code}."])->withInput();
        }

        $user = $request->user();
        $alreadyLinked = $child->guardians()->whereKey($user->id)->exists();

        if ($alreadyLinked) {
            return back()->with('success', "{$child->name} sudah dipautkan dengan akaun anda.");
        }

        // Teacher: alternative to auto-link — submit a transfer request for Admin approval.
        if ($user->isTeacher()) {
            $existingPending = StudentTransferRequest::pending()
                ->where('student_id', $child->id)
                ->where('to_teacher_id', $user->id)
                ->exists();

            if ($existingPending) {
                return back()->with('success', "Permohonan untuk menjadi guru baharu bagi {$child->name} ({$child->student_code}) sedang menunggu kelulusan pentadbir.");
            }

            $currentTeacher = $child->guardians()
                ->wherePivot('relationship', User::ROLE_TEACHER)
                ->orderBy('users.id')
                ->first();

            StudentTransferRequest::create([
                'student_id' => $child->id,
                'from_teacher_id' => $currentTeacher?->id,
                'to_teacher_id' => $user->id,
                'status' => StudentTransferRequest::STATUS_PENDING,
            ]);

            return redirect()->route('guardian.dashboard')
                ->with('success', "Permohonan untuk menjadi guru baharu bagi {$child->name} ({$child->student_code}) telah dihantar dan menunggu kelulusan pentadbir.");
        }

        if ($user->isParent() && $user->students()->count() >= self::MAX_CHILDREN_PER_PARENT) {
            return redirect()->route('guardian.dashboard')
                ->with('error', 'Had maksimum 5 anak telah dipenuhi.');
        }

        $child->guardians()->attach($user->id, [
            'relationship' => $user->role,
            'is_auto_assigned' => false,
        ]);

        return redirect()->route('guardian.dashboard')
            ->with('success', "{$child->name} kini dipautkan dengan akaun anda. Anda akan melihat kemajuan yang sama seperti penjaga lain.");
    }

    public function showChild(Request $request, Student $student): View
    {
        $this->authorizeGuardian($request->user(), $student);

        if ($request->user()->isParent()) {
            return $this->renderParentReports($request, $student);
        }

        $student->load(['guardians', 'assignedCategory', 'teacherReviewer', 'creator']);

        $attempts = $student->quizAttempts()->with('category')->latest()->take(20)->get();
        $gameAttempts = $student->gameAttempts()->latest()->take(10)->get();

        $recent = $student->progress()->with('sign.category')->latest('updated_at')->take(12)->get();

        $needsPractice = $student->progress()
            ->with('sign')
            ->where('mastered', false)
            ->where('practice_count', '>', 0)
            ->orderByDesc('practice_count')
            ->take(8)
            ->get();

        // Activity per day for the last 14 days (chart)
        $activity = collect(range(13, 0))
            ->mapWithKeys(fn ($d) => [now()->subDays($d)->format('Y-m-d') => 0])
            ->all();

        $student->progress()
            ->where('updated_at', '>=', now()->subDays(14)->startOfDay())
            ->get(['updated_at'])
            ->each(function ($p) use (&$activity) {
                $key = $p->updated_at->format('Y-m-d');
                if (array_key_exists($key, $activity)) {
                    $activity[$key]++;
                }
            });

        $quizAvgPct = $attempts->isNotEmpty()
            ? (int) round($attempts->avg(fn ($a) => $a->total > 0 ? ($a->score / $a->total) * 100 : 0))
            : null;

        $latestActivity = collect([
            $student->progress()->max('updated_at'),
            $student->quizAttempts()->max('created_at'),
            $student->exerciseAttempts()->max('created_at'),
            $student->gameAttempts()->max('created_at'),
        ])->filter()->map(fn ($ts) => Carbon::parse($ts))->max();

        $activityRef = $latestActivity ?? $student->created_at;
        $inactiveDays = $activityRef ? (int) $activityRef->diffInDays(now()) : 0;
        $isInactive = $activityRef ? $activityRef->lt(now()->subDays(self::INACTIVITY_DAYS_THRESHOLD)) : true;

        return view('guardian.child', [
            'child' => $student,
            'summary' => $student->progressSummary(),
            'attempts' => $attempts,
            'gameAttempts' => $gameAttempts,
            'recent' => $recent,
            'needsPractice' => $needsPractice,
            'activity' => $activity,
            'quizAvgPct' => $quizAvgPct,
            'inactiveDays' => $inactiveDays,
            'isInactive' => $isInactive,
            'categories' => Category::active()->orderBy('sort_order')->get(['id', 'name', 'icon']),
            'avatars' => Student::PIXEL_AVATARS,
            'isCreator' => $student->isCreatedBy($request->user()),
        ]);
    }

    /** Parent/teacher hands the device to the child without typing the PIN. */
    public function startLearning(Request $request, Student $student): RedirectResponse
    {
        $this->authorizeGuardian($request->user(), $student);

        Auth::guard('student')->login($student);

        return redirect()->route('learn.hub');
    }

    /** Update profile / reset PIN: creator of the profile or any linked parent. */
    public function updateChild(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeGuardian($user, $student);

        abort_unless(
            $student->isCreatedBy($user) || $user->isParent(),
            403,
            'Hanya pencipta profil atau ibu bapa boleh mengemas kini profil murid.'
        );

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'age' => ['nullable', 'integer', 'min:2', 'max:18'],
            'avatar' => ['required', Rule::in(Student::validAvatarKeys())],
            'pin' => ['nullable', 'digits:4'],
        ]);

        if (empty($data['pin'])) {
            unset($data['pin']);
        }

        $student->update($data);

        return back()->with('success', "Profil {$student->name} berjaya dikemas kini".(isset($data['pin']) ? ' dan PIN baharu telah ditetapkan.' : '.'));
    }

    /** Teacher-only: write feedback note and assign weekly homework module. */
    public function saveTeacherNote(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeGuardian($user, $student);

        $data = $request->validate([
            'teacher_note' => ['nullable', 'string', 'max:1000'],
            'assigned_category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
        ]);

        $student->update([
            'teacher_note' => $data['teacher_note'] ?: null,
            'assigned_category_id' => $data['assigned_category_id'] ?? null,
            'teacher_note_by' => $user->id,
            'teacher_note_updated_at' => now(),
        ]);

        return back()->with('success', "Ulasan dan tugasan untuk {$student->name} telah disimpan. Ibu bapa boleh melihatnya sekarang.");
    }

    /** Remove the link between this adult and the child (profile is kept). */
    public function unlinkChild(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeGuardian($user, $student);

        $student->guardians()->detach($user->id);

        // Orphaned profiles can no longer be reached by anyone, so clean them up
        if (! $student->guardians()->exists()) {
            $student->delete();
        }

        return redirect()->route('guardian.dashboard')->with('success', "{$student->name} telah dinyahpaut daripada akaun anda.");
    }

    /** Permanently delete a child profile: creator only. */
    public function destroyChild(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeGuardian($user, $student);

        abort_unless($student->isCreatedBy($user), 403, 'Hanya pencipta profil murid boleh memadam profil ini.');

        $name = $student->name;
        $student->delete();

        return redirect()->route('guardian.dashboard')->with('success', "Profil {$name} telah dipadam sepenuhnya.");
    }

    /** Parent Dedicated Page: Laporan Kemajuan & Graf (Figma Ibu Bapa 02 · 217:261). */
    public function reports(Request $request): View
    {
        return $this->renderParentReports($request);
    }

    private function renderParentReports(Request $request, ?Student $forcedChild = null): View
    {
        $user = $request->user();
        $children = $this->loadParentChildrenSummary($user);
        $inactiveStudents = $children->filter(fn (Student $c) => $c->is_inactive)->sortByDesc('inactive_days')->values();

        $range = (int) $request->query('range', 7) === 30 ? 30 : 7;
        $selectedId = (int) ($forcedChild?->id ?? $request->query('child', 0));
        $selectedChild = $children->firstWhere('id', $selectedId) ?? $children->first();

        $unitBars = collect();
        $strengths = collect();
        $suggestions = collect();
        $quizAttempts = collect();
        $gameAttempts = collect();
        $dailyMinutes = [];
        $totalMinutes = 0;
        $quizAvgPct = null;
        $totalCatalogSigns = 0;
        $totalMasteredSigns = 0;

        if ($selectedChild) {
            $summary = $selectedChild->summary ?? $selectedChild->progressSummary();
            $unitBars = collect($summary['categories'] ?? []);
            $totalCatalogSigns = (int) $unitBars->sum('total');
            $totalMasteredSigns = (int) $unitBars->sum('done');

            $strengths = $selectedChild->progress()
                ->with('sign.category')
                ->where('mastered', true)
                ->orderByDesc('best_confidence')
                ->take(3)
                ->get();

            $suggestions = $selectedChild->progress()
                ->with('sign.category')
                ->where('mastered', false)
                ->orderByDesc('practice_count')
                ->take(3)
                ->get();

            $quizAttempts = $selectedChild->quizAttempts()->with('category')->latest()->take(15)->get();
            $gameAttempts = $selectedChild->gameAttempts()->latest()->take(10)->get();

            $quizAvgPct = $quizAttempts->isNotEmpty()
                ? (int) round($quizAttempts->avg(fn ($a) => $a->total > 0 ? ($a->score / $a->total) * 100 : 0))
                : null;

            $dayNames = ['Aha', 'Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab'];
            $since = now()->subDays($range - 1)->startOfDay();
            $progressRows = $selectedChild->progress()
                ->where('updated_at', '>=', $since)
                ->get(['updated_at', 'practice_count']);
            $quizRows = $selectedChild->quizAttempts()
                ->where('created_at', '>=', $since)
                ->get(['created_at']);

            $countsByDay = [];
            for ($d = 6; $d >= 0; $d--) {
                $countsByDay[now()->subDays($d)->format('Y-m-d')] = 0;
            }
            foreach ($progressRows as $p) {
                $k = $p->updated_at?->format('Y-m-d');
                if ($k && array_key_exists($k, $countsByDay)) {
                    $countsByDay[$k] += max(1, min(4, (int) $p->practice_count)) * 4;
                }
            }
            foreach ($quizRows as $q) {
                $k = $q->created_at?->format('Y-m-d');
                if ($k && array_key_exists($k, $countsByDay)) {
                    $countsByDay[$k] += 6;
                }
            }

            $maxMin = max(1, ...array_values($countsByDay));
            for ($d = 6; $d >= 0; $d--) {
                $dt = now()->subDays($d);
                $k = $dt->format('Y-m-d');
                $mins = $countsByDay[$k] ?? 0;
                $totalMinutes += $mins;
                $dailyMinutes[] = [
                    'label' => $dayNames[$dt->dayOfWeek],
                    'minutes' => $mins,
                    'pct' => $mins > 0 ? max(16, (int) round(($mins / $maxMin) * 100)) : 8,
                    'is_peak' => $mins > 0 && $mins === $maxMin,
                    'is_today' => $d === 0,
                ];
            }
        }

        return view('guardian.reports', [
            'children' => $children,
            'inactiveStudents' => $inactiveStudents,
            'selectedChild' => $selectedChild,
            'range' => $range,
            'unitBars' => $unitBars,
            'strengths' => $strengths,
            'suggestions' => $suggestions,
            'quizAttempts' => $quizAttempts,
            'gameAttempts' => $gameAttempts,
            'dailyMinutes' => $dailyMinutes,
            'totalMinutes' => $totalMinutes,
            'quizAvgPct' => $quizAvgPct,
            'totalCatalogSigns' => $totalCatalogSigns,
            'totalMasteredSigns' => $totalMasteredSigns,
        ]);
    }

    /** Parent Dedicated Page: Urus Anak & PIN (Figma Ibu Bapa 04 · 218:157). */
    public function children(Request $request): View
    {
        $user = $request->user();
        $children = $this->loadParentChildrenSummary($user);
        $inactiveStudents = $children->filter(fn (Student $c) => $c->is_inactive)->sortByDesc('inactive_days')->values();

        return view('guardian.children', [
            'children' => $children,
            'inactiveStudents' => $inactiveStudents,
            'maxChildren' => self::MAX_CHILDREN_PER_PARENT,
            'avatars' => Student::PIXEL_AVATARS,
            'totalFamilyXp' => (int) $children->sum('stars'),
        ]);
    }

    /** Parent Dedicated Page: Daftar & Pautkan Anak (Figma Ibu Bapa 03 · 218:2). */
    public function createChild(Request $request): View
    {
        $user = $request->user();
        $children = $this->loadParentChildrenSummary($user);
        $inactiveStudents = $children->filter(fn (Student $c) => $c->is_inactive)->sortByDesc('inactive_days')->values();

        return view('guardian.children-create', [
            'children' => $children,
            'inactiveStudents' => $inactiveStudents,
            'maxChildren' => self::MAX_CHILDREN_PER_PARENT,
            'atChildLimit' => $children->count() >= self::MAX_CHILDREN_PER_PARENT,
            'avatars' => Student::PIXEL_AVATARS,
            'showcaseAvatarKeys' => ['adam', 'aisyah', 'mei', 'kavya', 'elvin', 'elena'],
        ]);
    }

    /** Parent Dedicated Page: Profil & Tetapan (Figma Ibu Bapa 05 · 218:344). */
    public function profile(Request $request): View
    {
        $user = $request->user();
        $children = $this->loadParentChildrenSummary($user);
        $inactiveStudents = $children->filter(fn (Student $c) => $c->is_inactive)->sortByDesc('inactive_days')->values();

        return view('guardian.profile', [
            'user' => $user,
            'children' => $children,
            'inactiveStudents' => $inactiveStudents,
            'maxChildren' => self::MAX_CHILDREN_PER_PARENT,
            'totalFamilyXp' => (int) $children->sum('stars'),
        ]);
    }

    /** Save Parent Profile & Password updates. */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8'],
        ]);

        if (! empty($data['new_password'])) {
            if (empty($data['current_password']) || ! Hash::check($data['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Kata laluan semasa tidak sepadan.'])->withInput();
            }
            $user->password = $data['new_password'];
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->save();

        return redirect()->route('guardian.profile')
            ->with('success', 'Maklumat profil penjaga berjaya dikemas kini.');
    }

    /** Teacher Dedicated Page: Keputusan & Nota Bimbingan (Figma Guru 04 · 220:371). */
    public function teacherResults(Request $request): View
    {
        $user = $request->user();
        $students = $this->loadParentChildrenSummary($user);
        $categories = Category::active()->orderBy('sort_order')->get(['id', 'name', 'icon']);

        $selectedId = (int) $request->query('student', 0);
        $selectedStudent = $students->firstWhere('id', $selectedId)
            ?? $students->sortBy(fn (Student $s) => $s->summary['overall'] ?? 0)->first();

        $needsReview = $selectedStudent
            ? $selectedStudent->progress()
                ->with('sign:id,word,category_id')
                ->where('mastered', false)
                ->orderBy('best_confidence')
                ->take(4)
                ->get()
            : collect();

        $avgScore = $students->isNotEmpty()
            ? (int) round($students->avg(fn (Student $s) => $s->summary['overall'] ?? 0))
            : 0;

        return view('guardian.teacher-results', [
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'needsReview' => $needsReview,
            'categories' => $categories,
            'avgScore' => $avgScore,
            'inactiveStudents' => $students->filter(fn (Student $s) => $s->is_inactive)->values(),
        ]);
    }

    /** Teacher Dedicated Page: Notifikasi Murid Tidak Aktif > 7 Hari (Figma Guru 06 · 251:30). */
    public function teacherNotifications(Request $request): View
    {
        $user = $request->user();
        $students = $this->loadParentChildrenSummary($user);
        $inactiveStudents = $students
            ->filter(fn (Student $s) => $s->is_inactive)
            ->sortByDesc('inactive_days')
            ->values();
        $activeThisWeek = $students->filter(fn (Student $s) => ! $s->is_inactive)->count();

        return view('guardian.teacher-notifications', [
            'students' => $students,
            'inactiveStudents' => $inactiveStudents,
            'activeThisWeek' => $activeThisWeek,
        ]);
    }

    /** Teacher Dedicated Page: Pautkan Kod Murid & Pertukaran Guru (Figma Guru 07 · 258:2). */
    public function teacherLink(Request $request): View
    {
        $user = $request->user();
        $students = $this->loadParentChildrenSummary($user);

        $pendingTransfers = StudentTransferRequest::pending()
            ->where('to_teacher_id', $user->id)
            ->with(['student:id,name,student_code,avatar', 'fromTeacher:id,name'])
            ->latest()
            ->get();

        $autoAssignedCount = $user->students()->wherePivot('is_auto_assigned', true)->count();
        $manualLinkedCount = max(0, $students->count() - $autoAssignedCount);

        return view('guardian.teacher-link', [
            'students' => $students,
            'inactiveStudents' => $students->filter(fn (Student $s) => $s->is_inactive)->values(),
            'pendingTransfers' => $pendingTransfers,
            'autoAssignedCount' => $autoAssignedCount,
            'manualLinkedCount' => $manualLinkedCount,
        ]);
    }

    /** Teacher Dedicated Page: Slip Kod Log Masuk Murid (Figma Guru 05 · 220:811). */
    public function teacherSlips(Request $request): View
    {
        $user = $request->user();
        $students = $this->loadParentChildrenSummary($user);
        $exerciseCount = Exercise::where('user_id', $user->id)->count();
        $avgScore = $students->isNotEmpty()
            ? (int) round($students->avg(fn (Student $s) => $s->summary['overall'] ?? 0))
            : 0;

        return view('guardian.teacher-slips', [
            'user' => $user,
            'students' => $students,
            'inactiveStudents' => $students->filter(fn (Student $s) => $s->is_inactive)->values(),
            'exerciseCount' => $exerciseCount,
            'avgScore' => $avgScore,
        ]);
    }

    /** Teacher Dedicated Page: Profil Guru & Tetapan Sekolah. */
    public function teacherProfile(Request $request): View
    {
        $user = $request->user();
        $students = $this->loadParentChildrenSummary($user);
        $exerciseCount = Exercise::where('user_id', $user->id)->count();
        $avgScore = $students->isNotEmpty()
            ? (int) round($students->avg(fn (Student $s) => $s->summary['overall'] ?? 0))
            : 0;

        return view('guardian.teacher-profile', [
            'user' => $user,
            'students' => $students,
            'inactiveStudents' => $students->filter(fn (Student $s) => $s->is_inactive)->values(),
            'exerciseCount' => $exerciseCount,
            'avgScore' => $avgScore,
        ]);
    }

    /** Save Teacher Profile, School Name & optional Password update. */
    public function updateTeacherProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'school_name' => ['nullable', 'string', 'max:120'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8'],
        ]);

        if (! empty($data['new_password'])) {
            if (empty($data['current_password']) || ! Hash::check($data['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Kata laluan semasa tidak sepadan.'])->withInput();
            }
            $user->password = $data['new_password'];
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->school_name = $data['school_name'] ?: $user->school_name;
        $user->save();

        return redirect()->route('guardian.teacher.profile')
            ->with('success', 'Profil guru berjaya dikemas kini.');
    }

    private function loadParentChildrenSummary(User $user): Collection
    {
        $cutoff = now()->subDays(self::INACTIVITY_DAYS_THRESHOLD);

        return $user->students()
            ->with(['guardians:id,name,role', 'assignedCategory:id,name,icon,color', 'teacherReviewer:id,name'])
            ->withCount(['progress as mastered_count' => fn ($q) => $q->where('mastered', true)])
            ->withCount('quizAttempts')
            ->withMax('progress as last_progress_at', 'updated_at')
            ->withMax('quizAttempts as last_quiz_at', 'created_at')
            ->withMax('exerciseAttempts as last_exercise_at', 'created_at')
            ->withMax('gameAttempts as last_game_at', 'created_at')
            ->orderBy('name')
            ->get()
            ->map(function (Student $child) use ($cutoff) {
                $child->summary = $child->progressSummary();
                $latestActivity = collect([
                    $child->last_progress_at,
                    $child->last_quiz_at,
                    $child->last_exercise_at,
                    $child->last_game_at,
                ])->filter()->map(fn ($ts) => Carbon::parse($ts))->max();

                $child->last_active = $latestActivity;
                $activityRef = $latestActivity ?? $child->created_at;
                $child->inactive_days = $activityRef ? (int) $activityRef->diffInDays(now()) : 0;
                $child->is_inactive = $activityRef ? $activityRef->lt($cutoff) : true;
                $child->linked_teachers = $child->guardians->where('role', User::ROLE_TEACHER)->values();
                $child->streak_days = $child->is_inactive ? 0 : max(1, min(7, 7 - $child->inactive_days));

                return $child;
            });
    }

    private function authorizeGuardian(User $user, Student $student): void
    {
        abort_unless($student->guardians()->whereKey($user->id)->exists(), 403, 'Murid ini tidak dipautkan dengan akaun anda.');
    }
}
