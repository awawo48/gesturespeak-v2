<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Student;
use App\Models\StudentTransferRequest;
use App\Models\User;
use App\Services\TeacherAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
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

        // Class analytics & pending transfer requests (teacher view)
        $classStats = null;
        $pendingTransferRequests = collect();
        if ($user->isTeacher()) {
            $count = $children->count();
            $top = $children->sortByDesc(fn ($c) => $c->summary['overall'])->first();
            $classStats = [
                'total' => $count,
                'average' => $count ? (int) round($children->avg(fn ($c) => $c->summary['overall'])) : 0,
                'top' => $top,
                'needs_help' => $children->filter(fn ($c) => $c->summary['overall'] < 30)->count(),
                'without_parent' => $children->where('has_parent', false)->count(),
            ];

            $pendingTransferRequests = StudentTransferRequest::pending()
                ->where('to_teacher_id', $user->id)
                ->with(['student:id,name,student_code', 'fromTeacher:id,name'])
                ->latest()
                ->get();
        }

        return view('guardian.dashboard', [
            'children' => $children,
            'inactiveStudents' => $inactiveStudents,
            'maxChildren' => self::MAX_CHILDREN_PER_PARENT,
            'avatars' => Student::PIXEL_AVATARS,
            'classStats' => $classStats,
            'pendingTransferRequests' => $pendingTransferRequests,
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

        return view('guardian.child', [
            'child' => $student,
            'summary' => $student->progressSummary(),
            'attempts' => $attempts,
            'gameAttempts' => $gameAttempts,
            'recent' => $recent,
            'needsPractice' => $needsPractice,
            'activity' => $activity,
            'categories' => Category::orderBy('sort_order')->get(['id', 'name', 'icon']),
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
            'assigned_category_id' => ['nullable', 'integer', 'exists:categories,id'],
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

    private function authorizeGuardian(User $user, Student $student): void
    {
        abort_unless($student->guardians()->whereKey($user->id)->exists(), 403, 'Murid ini tidak dipautkan dengan akaun anda.');
    }
}
