<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Exercise;
use App\Models\GestureSample;
use App\Models\QuizAttempt;
use App\Models\Sign;
use App\Models\SignProgress;
use App\Models\Student;
use App\Models\StudentTransferRequest;
use App\Models\User;
use App\Services\TeacherAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Administrator Control Panel:
 * - System overview & analytics
 * - User management (Parents & Teachers), teacher quota & student balancing
 * - Student management & guardian links
 * - BIM sign content management
 */
class AdminController extends Controller
{
    public function __construct(private readonly TeacherAssignmentService $teacherAssignment) {}
    public function dashboard(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_parents' => User::where('role', User::ROLE_PARENT)->count(),
            'total_teachers' => User::where('role', User::ROLE_TEACHER)->count(),
            'approved_teachers' => $this->teacherAssignment->approvedTeacherCount(),
            'max_teachers' => $this->teacherAssignment->getMaxTeachers(),
            'pending_teachers' => User::where('role', User::ROLE_TEACHER)->where('status', User::STATUS_PENDING)->count(),
            'pending_transfer_requests' => StudentTransferRequest::pending()->count(),
            'total_students' => Student::count(),
            'total_signs' => Sign::count(),
            'total_practices' => SignProgress::sum('practice_count'),
            'total_mastered' => SignProgress::where('mastered', true)->count(),
            'total_quizzes' => QuizAttempt::count(),
        ];

        $recentStudents = Student::with('guardians')->latest()->take(6)->get();
        $recentQuizzes = QuizAttempt::with(['student', 'category'])->latest()->take(6)->get();

        // Real AI dataset readiness across BIM curriculum modules (single aggregate query)
        $sampleSummary = GestureSample::countsByType();
        $samplesByLabel = $sampleSummary['by_label'];

        $moduleReadiness = Category::with('signs')
            ->orderBy('sort_order')
            ->get()
            ->map(function ($cat) use ($samplesByLabel) {
                $total = $cat->signs->count();
                $steps = 0;
                $dtw = 0;
                $static = 0;
                foreach ($cat->signs as $sign) {
                    $types = $samplesByLabel[strtoupper($sign->label)] ?? ['steps' => 0, 'sequence' => 0, 'static' => 0];
                    if ($types['steps'] > 0) {
                        $steps++;
                    } elseif ($types['sequence'] > 0) {
                        $dtw++;
                    } elseif ($types['static'] > 0) {
                        $static++;
                    }
                }
                $ready = $steps + $dtw + $static;

                return [
                    'name' => $cat->name,
                    'total' => $total,
                    'ready' => $ready,
                    'steps' => $steps,
                    'dtw' => $dtw,
                    'static' => $static,
                    'missing' => max(0, $total - $ready),
                ];
            });

        // 7-day daily activity trend for line-chart analysis (SQLite & MySQL compatible)
        $since = now()->subDays(6)->startOfDay();
        $quizzesByDay = QuizAttempt::where('created_at', '>=', $since)
            ->get(['score', 'total', 'created_at'])
            ->groupBy(fn ($q) => $q->created_at->format('Y-m-d'));
        $samplesByDay = GestureSample::where('created_at', '>=', $since)
            ->get(['created_at'])
            ->groupBy(fn ($s) => $s->created_at->format('Y-m-d'));

        $dailyActivity = collect(range(6, 0))->map(function (int $daysAgo) use ($quizzesByDay, $samplesByDay) {
            $date = now()->subDays($daysAgo);
            $key = $date->format('Y-m-d');
            $dayQuizzes = $quizzesByDay->get($key, collect());
            $daySamples = $samplesByDay->get($key, collect());
            $avgPct = $dayQuizzes->isNotEmpty()
                ? (int) round($dayQuizzes->avg(fn ($q) => $q->total > 0 ? ($q->score / $q->total) * 100 : 0))
                : null;

            return [
                'date' => $key,
                'label' => $daysAgo === 0 ? 'Hari ini' : $date->format('d/m'),
                'quizzes' => $dayQuizzes->count(),
                'samples' => $daySamples->count(),
                'avg_pct' => $avgPct,
            ];
        })->values();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentStudents' => $recentStudents,
            'recentQuizzes' => $recentQuizzes,
            'moduleReadiness' => $moduleReadiness,
            'dailyActivity' => $dailyActivity,
            'sampleTotals' => [
                'steps' => $sampleSummary['totals']['steps'],
                'sequence' => $sampleSummary['totals']['sequence'],
                'static' => $sampleSummary['totals']['static'],
            ],
        ]);
    }

    public function users(Request $request): View
    {
        $query = User::withCount('students')->where('role', '!=', User::ROLE_ADMIN);
        $search = (string) $request->input('search', '');
        $role = (string) $request->input('role', '');
        $status = (string) $request->input('status', '');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('school_name', 'like', "%{$search}%");
            });
        }

        if ($role !== '') {
            $query->where('role', $role);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $users = $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest()->paginate(15)->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'pendingCount' => User::where('role', User::ROLE_TEACHER)->where('status', User::STATUS_PENDING)->count(),
            'teacherQuotaFull' => $this->teacherAssignment->isTeacherLimitReached(),
        ]);
    }

    /** Dedicated Page: Kuota Guru, Agihan & Pertukaran (Figma Admin 06 · 259:2). */
    public function quota(): View
    {
        return view('admin.quota', [
            'approvedTeachersCount' => $this->teacherAssignment->approvedTeacherCount(),
            'maxTeachers' => $this->teacherAssignment->getMaxTeachers(),
            'teacherQuotaFull' => $this->teacherAssignment->isTeacherLimitReached(),
            'totalParentsCount' => User::where('role', User::ROLE_PARENT)->count(),
            'totalStudentsCount' => Student::count(),
            'teacherDistribution' => $this->teacherAssignment->teacherDistribution(),
            'unassignedStudentsCount' => $this->teacherAssignment->unassignedStudentsCount(),
            'pendingTransferRequests' => StudentTransferRequest::pending()
                ->with(['student:id,name,student_code,avatar', 'fromTeacher:id,name', 'toTeacher:id,name,email'])
                ->latest()
                ->get(),
        ]);
    }

    /** Dedicated Page: Laporan & Analitik Kuiz (Figma Admin 04 · 222:245). */
    public function reports(Request $request): View
    {
        $range = (string) $request->query('range', '30d');
        if (! in_array($range, ['7d', '30d', 'all'], true)) {
            $range = '30d';
        }

        $since = match ($range) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        $rangeLabel = match ($range) {
            '7d' => '7 Hari Terkini',
            '30d' => '30 Hari Terkini',
            default => 'Sepanjang Masa',
        };

        $totalStudents = max(1, Student::count());
        $attempts = QuizAttempt::with('category')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->get(['id', 'student_id', 'category_id', 'score', 'total', 'stars', 'created_at']);
        $totalSessions = $attempts->count();
        $totalQuizXp = (int) $attempts->sum('stars') * 10;

        $avgQuizScore = $totalSessions > 0
            ? round($attempts->avg(fn ($a) => $a->total > 0 ? ($a->score / $a->total) * 100 : 0), 1)
            : 0.0;

        $passedCount = $attempts->filter(fn ($a) => $a->total > 0 && ($a->score / $a->total) >= 0.7)->count();
        $completionRate = $totalSessions > 0 ? round(($passedCount / $totalSessions) * 100, 1) : 0.0;

        $masteredBySign = SignProgress::where('mastered', true)
            ->selectRaw('sign_id, COUNT(DISTINCT student_id) as students_done')
            ->groupBy('sign_id')
            ->pluck('students_done', 'sign_id');

        $unitAnalytics = Category::with('signs:id,category_id')
            ->orderBy('sort_order')
            ->get()
            ->map(function (Category $cat) use ($masteredBySign, $totalStudents) {
                $signIds = $cat->signs->pluck('id');
                $totalPossible = max(1, $signIds->count() * $totalStudents);
                $doneSum = $signIds->sum(fn ($id) => (int) ($masteredBySign[$id] ?? 0));
                $pct = (int) round(($doneSum / $totalPossible) * 100);
                $masteredStudents = $signIds->isNotEmpty()
                    ? (int) round($doneSum / max(1, $signIds->count()))
                    : 0;

                return [
                    'name' => $cat->name,
                    'mastered_students' => $masteredStudents,
                    'percent' => min(100, $pct),
                    'status' => $pct >= 85 ? 'Cemerlang' : ($pct >= 65 ? 'Baik' : ($pct >= 45 ? 'Sederhana' : 'Perlu Fokus')),
                    'tone' => $pct >= 85 ? 'green' : ($pct >= 65 ? 'sky' : ($pct >= 45 ? 'amber' : 'red')),
                ];
            });

        $avgUnitMastery = $unitAnalytics->isNotEmpty()
            ? round($unitAnalytics->avg('percent'), 1)
            : 0.0;

        $topClasses = User::where('role', User::ROLE_TEACHER)
            ->where('status', User::STATUS_APPROVED)
            ->with(['students:id,stars'])
            ->get()
            ->map(function (User $teacher) {
                $studentCount = $teacher->students->count();
                $totalXp = (int) $teacher->students->sum('stars');

                return [
                    'teacher_name' => $teacher->name,
                    'school_name' => $teacher->school_name ?: 'Kelas BIM',
                    'student_count' => $studentCount,
                    'total_xp' => $totalXp,
                ];
            })
            ->sortByDesc('total_xp')
            ->take(4)
            ->values();

        $totalExercises = \App\Models\ExerciseAttempt::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->count();
        $totalGames = \App\Models\GameAttempt::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->count();
        $totalAllAssessments = $totalSessions + $totalExercises + $totalGames;

        return view('admin.reports', [
            'range' => $range,
            'rangeLabel' => $rangeLabel,
            'completionRate' => $completionRate,
            'passedCount' => $passedCount,
            'avgQuizScore' => $avgQuizScore,
            'totalSessions' => $totalSessions,
            'totalQuizXp' => $totalQuizXp,
            'unitAnalytics' => $unitAnalytics,
            'avgUnitMastery' => $avgUnitMastery,
            'topClasses' => $topClasses,
            'totalExercises' => $totalExercises,
            'totalGames' => $totalGames,
            'quizSharePct' => $totalAllAssessments > 0 ? (int) round(($totalSessions / $totalAllAssessments) * 100) : 0,
            'exerciseSharePct' => $totalAllAssessments > 0 ? (int) round(($totalExercises / $totalAllAssessments) * 100) : 0,
            'gameSharePct' => $totalAllAssessments > 0 ? (int) round(($totalGames / $totalAllAssessments) * 100) : 0,
        ]);
    }

    public function approveUser(User $user): RedirectResponse
    {
        $isActivatingTeacher = $user->isTeacher() && ! $user->isApproved();

        if ($isActivatingTeacher && $this->teacherAssignment->isTeacherLimitReached()) {
            $max = $this->teacherAssignment->getMaxTeachers();

            return back()->with('error', "Had maksimum guru ({$max}) telah dicapai. Naikkan had guru atau tolak/padam akaun guru lain terlebih dahulu.");
        }

        $user->update(['status' => User::STATUS_APPROVED, 'approved_at' => now()]);

        if ($isActivatingTeacher) {
            $result = $this->teacherAssignment->rebalanceStudents();

            if ($result['assigned'] > 0 || $result['moved'] > 0) {
                return back()->with('success', "Akaun {$user->name} telah diluluskan dan agihan murid telah diseimbangkan ({$result['assigned']} murid baharu dipautkan, {$result['moved']} murid diagih semula).");
            }
        }

        return back()->with('success', "Akaun {$user->name} telah diluluskan.");
    }

    public function teacherCard(User $user): StreamedResponse
    {
        $path = $user->teacher_card_path ?? null;

        if (
            ! $user->isTeacher()
            || ! is_string($path)
            || $path === ''
            || str_contains($path, '..')
            || ! Storage::disk('public')->exists($path)
        ) {
            abort(404);
        }

        return Storage::disk('public')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function rejectUser(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akaun admin tidak boleh ditolak.');
        }

        $user->update(['status' => User::STATUS_REJECTED, 'approved_at' => null]);

        if ($user->isTeacher()) {
            $user->students()->detach();
            $this->teacherAssignment->rebalanceStudents();

            return back()->with('success', "Akaun {$user->name} telah ditolak dan muridnya diagihkan semula secara seimbang.");
        }

        return back()->with('success', "Akaun {$user->name} telah ditolak.");
    }

    public function deleteUser(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akaun pentadbir tidak boleh dipadam.');
        }

        $wasApprovedTeacher = $user->isTeacher() && $user->isApproved();
        $user->delete();

        if ($wasApprovedTeacher) {
            $this->teacherAssignment->rebalanceStudents();

            return back()->with('success', 'Akaun guru telah dipadam dan murid telah diagihkan semula secara seimbang.');
        }

        return back()->with('success', 'Akaun pengguna telah dipadam.');
    }

    public function updateTeacherLimit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'max_teachers' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $limit = (int) $data['max_teachers'];
        $this->teacherAssignment->setMaxTeachers($limit);

        return back()->with('success', "Had maksimum guru dalam sistem telah dikemas kini kepada {$limit} orang.");
    }

    public function rebalanceTeachers(): RedirectResponse
    {
        $result = $this->teacherAssignment->rebalanceStudents();

        if ($result['teachers'] === 0) {
            return back()->with('error', 'Tiada guru yang diluluskan untuk diagihkan murid.');
        }

        return back()->with('success', "Agihan murid selesai diseimbangkan merentas {$result['teachers']} guru ({$result['assigned']} murid baharu dipautkan, {$result['moved']} murid diagih semula).");
    }

    public function approveTransferRequest(Request $request, StudentTransferRequest $transferRequest): RedirectResponse
    {
        if (! $transferRequest->isPending()) {
            return back()->with('error', 'Permohonan pertukaran guru ini telah diproses sebelum ini.');
        }

        $transferRequest->loadMissing(['student', 'toTeacher']);
        $student = $transferRequest->student;
        $toTeacher = $transferRequest->toTeacher;

        if (! $student || ! $toTeacher || ! $toTeacher->isTeacher() || ! $toTeacher->isApproved()) {
            $transferRequest->update([
                'status' => StudentTransferRequest::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return back()->with('error', 'Permohonan tidak dapat diluluskan kerana murid atau akaun guru pemohon tidak lagi aktif.');
        }

        DB::transaction(function () use ($request, $transferRequest, $student, $toTeacher) {
            $this->teacherAssignment->transferStudentToTeacher($student, $toTeacher);

            $now = now();
            $transferRequest->update([
                'status' => StudentTransferRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => $now,
            ]);

            // Close any other competing pending requests for the same student.
            StudentTransferRequest::pending()
                ->where('student_id', $student->id)
                ->whereKeyNot($transferRequest->id)
                ->update([
                    'status' => StudentTransferRequest::STATUS_REJECTED,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => $now,
                ]);
        });

        return back()->with('success', "Permohonan diluluskan. {$student->name} ({$student->student_code}) kini dipautkan kepada {$toTeacher->name}.");
    }

    public function rejectTransferRequest(Request $request, StudentTransferRequest $transferRequest): RedirectResponse
    {
        if (! $transferRequest->isPending()) {
            return back()->with('error', 'Permohonan pertukaran guru ini telah diproses sebelum ini.');
        }

        $transferRequest->loadMissing(['student', 'toTeacher']);

        $transferRequest->update([
            'status' => StudentTransferRequest::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $studentName = $transferRequest->student?->name ?? 'murid';

        return back()->with('success', "Permohonan pertukaran guru bagi {$studentName} telah ditolak.");
    }

    public function students(Request $request): View
    {
        $query = Student::with(['guardians', 'progress'])->withCount('quizAttempts');
        $search = (string) $request->input('search', '');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('student_code', 'like', "%{$search}%");
            });
        }

        $students = $query->latest()->paginate(15)->withQueryString();

        return view('admin.students', [
            'students' => $students,
            'search' => $search,
            'totalSignsCount' => Sign::count(),
            'studentStats' => [
                'total_students' => Student::count(),
                'total_stars' => (int) Student::sum('stars'),
                'total_quizzes' => QuizAttempt::count(),
                'total_mastered' => SignProgress::where('mastered', true)->count(),
            ],
        ]);
    }

    public function showStudent(Student $student): View
    {
        $student->load(['guardians', 'assignedCategory', 'teacherReviewer', 'creator']);

        $progress = $student->progress()->with('sign.category')->latest('updated_at')->get();

        return view('admin.student-show', [
            'student' => $student,
            'summary' => $student->progressSummary(),
            'attempts' => $student->quizAttempts()->with('category')->latest()->take(30)->get(),
            'recent' => $progress->take(15),
            'stats' => [
                'practices' => (int) $progress->sum('practice_count'),
                'mastered' => $progress->where('mastered', true)->count(),
                'quizzes' => $student->quizAttempts()->count() + $student->exerciseAttempts()->count(),
                'best_stars' => (int) $student->quizAttempts()->max('stars'),
            ],
        ]);
    }

    public function deleteStudent(Student $student): RedirectResponse
    {
        $student->delete();

        return back()->with('success', "Profil murid {$student->name} telah dipadam.");
    }

    public function signs(Request $request): View
    {
        $categories = Category::withCount([
            'signs',
            'signs as video_signs_count' => fn ($q) => $q->whereNotNull('video')->where('video', '!=', ''),
        ])->orderBy('sort_order')->get();
        $query = Sign::with('category');
        $catId = (string) $request->input('category', '');
        $search = (string) $request->input('search', '');

        if ($catId !== '') {
            $query->where('category_id', $catId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('word', 'like', "%{$search}%")
                  ->orWhere('label', 'like', "%{$search}%");
            });
        }

        $signs = $query->orderBy('category_id')->orderBy('sort_order')->paginate(20)->withQueryString();
        $sampleCountsByLabel = array_map(
            fn (array $row) => $row['total'],
            GestureSample::countsByType()['by_label']
        );

        $labelSignCounts = Sign::selectRaw('UPPER(label) as lbl, COUNT(*) as total')
            ->groupBy('lbl')
            ->pluck('total', 'lbl')
            ->map(fn ($n) => (int) $n)
            ->all();

        return view('admin.signs', [
            'signs' => $signs,
            'categories' => $categories,
            'selectedCategory' => $catId,
            'search' => $search,
            'sampleCountsByLabel' => $sampleCountsByLabel,
            'labelSignCounts' => $labelSignCounts,
            'signStats' => [
                'total' => Sign::count(),
                'static' => Sign::where('is_static', true)->count(),
                'dynamic' => Sign::where('is_static', false)->count(),
                'with_video' => Sign::whereNotNull('video')->where('video', '!=', '')->count(),
            ],
        ]);
    }

    public function toggleCategory(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        $message = $category->is_active
            ? "Modul {$category->name} kini dipaparkan di hab pembelajaran pelajar."
            : "Modul {$category->name} telah disembunyikan daripada hab pembelajaran pelajar.";

        return back()->with('success', $message);
    }

    public function updateSign(Request $request, Sign $sign): RedirectResponse
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'max:100'],
            'meaning_en' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string'],
            'is_static' => ['required', 'boolean'],
            'video' => ['nullable', 'file', 'mimes:mp4,webm,mov', 'max:25600'],
            'remove_video' => ['nullable', 'boolean'],
        ], [
            'video.mimes' => 'Format video mestilah MP4, WebM atau MOV.',
            'video.max' => 'Saiz video tidak boleh melebihi 25 MB.',
        ]);

        $updateData = [
            'word' => $data['word'],
            'meaning_en' => $data['meaning_en'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'is_static' => $data['is_static'],
        ];

        $oldVideo = $sign->video;
        $videoUploaded = false;
        $videoRemoved = false;

        if ($request->hasFile('video')) {
            $file = $request->file('video');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'mp4');
            $slug = Str::slug($sign->label ?: $data['word']) ?: 'sign';
            $filename = "{$slug}-{$sign->id}-".time().'-'.Str::lower(Str::random(4)).".{$ext}";

            if ($this->useR2VideoStorage()) {
                Storage::disk('r2')->putFileAs('videos/uploads', $file, $filename, 'public');
                $r2Url = rtrim((string) config('filesystems.disks.r2.url'), '/');
                $updateData['video'] = "{$r2Url}/videos/uploads/{$filename}";
            } else {
                $uploadDir = public_path('media/videos/uploads');
                File::ensureDirectoryExists($uploadDir);
                $file->move($uploadDir, $filename);
                $updateData['video'] = "media/videos/uploads/{$filename}";
            }

            $videoUploaded = true;
        } elseif ($request->boolean('remove_video')) {
            $updateData['video'] = null;
            $videoRemoved = true;
        }

        $sign->update($updateData);

        if ($videoUploaded || $videoRemoved) {
            $this->deleteUploadedVideoIfUnused($oldVideo);
        }

        $message = match (true) {
            $videoUploaded => "Isyarat {$sign->word} dan video rujukan berjaya dikemas kini.",
            $videoRemoved => "Isyarat {$sign->word} dikemas kini dan video rujukan telah dibuang.",
            default => "Isyarat {$sign->word} berjaya dikemas kini.",
        };

        return back()->with('success', $message);
    }

    public function deleteSign(Request $request, Sign $sign): RedirectResponse
    {
        $deleteSamples = $request->boolean('delete_samples');
        $signId = (int) $sign->id;
        $word = $sign->word;
        $label = strtoupper(trim((string) $sign->label));
        $oldVideo = $sign->video;
        $deletedSamples = 0;

        DB::transaction(function () use ($sign, $signId, $label, $deleteSamples, &$deletedSamples) {
            Exercise::where('type', Exercise::TYPE_CHOICE)->get()->each(function (Exercise $exercise) use ($signId) {
                $originalItems = array_map('intval', $exercise->items ?? []);
                $newItems = array_values(array_filter($originalItems, fn (int $id) => $id !== $signId));
                $itemsChanged = $newItems !== $originalItems;

                $cameraChanged = false;
                $newCameraItems = null;
                if (is_array($exercise->camera_items)) {
                    $originalCamera = array_map('intval', $exercise->camera_items);
                    $filteredCamera = array_values(array_filter($originalCamera, fn (int $id) => $id !== $signId));
                    $cameraChanged = $filteredCamera !== $originalCamera;
                    $newCameraItems = $filteredCamera !== [] ? $filteredCamera : null;
                }

                if ($itemsChanged || $cameraChanged) {
                    $exercise->update([
                        'items' => $newItems,
                        'camera_items' => $newCameraItems,
                        'is_active' => $newItems === [] ? false : $exercise->is_active,
                    ]);
                }
            });

            SignProgress::where('sign_id', $signId)->delete();
            $sign->delete();

            if ($deleteSamples && $label !== '' && ! Sign::whereRaw('UPPER(label) = ?', [$label])->exists()) {
                $deletedSamples = GestureSample::whereRaw('UPPER(label) = ?', [$label])->delete();
            }
        });

        $this->deleteUploadedVideoIfUnused($oldVideo);

        $message = $deletedSamples > 0
            ? "Isyarat {$word} ({$label}) dan {$deletedSamples} sampel AI berkaitan telah dipadam."
            : "Isyarat {$word} ({$label}) telah dipadam.";

        return back()->with('success', $message);
    }

    private function useR2VideoStorage(): bool
    {
        $cfg = config('filesystems.disks.r2', []);

        return is_array($cfg)
            && filled($cfg['bucket'] ?? null)
            && filled($cfg['key'] ?? null)
            && filled($cfg['secret'] ?? null)
            && filled($cfg['endpoint'] ?? null)
            && filled($cfg['url'] ?? null);
    }

    private function deleteUploadedVideoIfUnused(?string $videoPath): void
    {
        if (! is_string($videoPath) || $videoPath === '' || str_contains($videoPath, '..')) {
            return;
        }

        if (Sign::where('video', $videoPath)->exists()) {
            return;
        }

        $r2Url = rtrim((string) config('filesystems.disks.r2.url'), '/');
        $r2Prefix = $r2Url !== '' ? "{$r2Url}/videos/uploads/" : null;

        if ($r2Prefix !== null && str_starts_with($videoPath, $r2Prefix) && $this->useR2VideoStorage()) {
            $objectKey = ltrim(substr($videoPath, strlen($r2Url)), '/');
            Storage::disk('r2')->delete($objectKey);

            return;
        }

        if (! str_starts_with($videoPath, 'media/videos/uploads/')) {
            return;
        }

        $fullPath = public_path($videoPath);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
