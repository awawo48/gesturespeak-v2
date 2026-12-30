<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\QuizAttempt;
use App\Models\Sign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Gamified quizzes:
 * - Pilihan Jawapan : watch the sign, pick the right word
 * - Mengeja         : watch the sign, build the word from letter tiles
 * - Padan Pasangan  : match 4 BIM signs to their words
 * - Latihan Guru    : teacher-made exercises (choice / spelling)
 */
class QuizController extends Controller
{
    public function index(): View
    {
        $student = Auth::guard('student')->user();
        $readyIndex = Sign::cameraReadyIndex();
        $categories = Category::active()
            ->with('signs:id,category_id,label,word,is_static')
            ->withCount('signs')
            ->has('signs', '>=', 4)
            ->orderBy('sort_order')
            ->get();

        // Best stars per category (choice + spelling combined)
        $attempts = $student->quizAttempts()
            ->selectRaw('category_id, MAX(stars) as best_stars, MAX(score) as best_score, COUNT(*) as attempt_count')
            ->groupBy('category_id')
            ->get()
            ->keyBy('category_id');

        $categories->each(function ($cat) use ($attempts, $readyIndex) {
            $record = $attempts->get($cat->id);
            $cat->best_stars = $record ? (int) $record->best_stars : 0;
            $cat->best_score = $record ? (int) $record->best_score : 0;
            $cat->attempt_count = $record ? (int) $record->attempt_count : 0;
            $cat->can_spell = $this->spellableSigns($cat->signs)->count() >= 3;
            $cat->camera_ready_count = $cat->signs
                ->filter(fn (Sign $s) => $s->isCameraReady($readyIndex))
                ->count();
        });

        $exercises = $student->teacherExercises()->get();
        $exerciseBest = $student->exerciseAttempts()
            ->selectRaw('exercise_id, MAX(stars) as best_stars, MAX(score) as best_score, MAX(total) as total')
            ->groupBy('exercise_id')
            ->get()
            ->keyBy('exercise_id');

        $streakDays = $this->computeStreakDays($student);

        return view('quiz.index', [
            'student' => $student,
            'categories' => $categories,
            'exercises' => $exercises,
            'exerciseBest' => $exerciseBest,
            'streakDays' => $streakDays,
        ]);
    }

    public function play(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        $student = Auth::guard('student')->user();
        $rawMode = (string) $request->query('mode', 'choice');
        $mode = in_array($rawMode, ['spelling', 'match'], true) ? $rawMode : 'choice';
        $allSigns = $category->signs()->get();

        if ($mode === 'spelling') {
            $pool = $this->spellableSigns($allSigns);
            abort_if($pool->count() < 1, 404);
            $questions = $pool->shuffle()->take(5)->map(fn (Sign $s) => $this->spellQuestion($s->word, $s))->values();
        } elseif ($mode === 'match') {
            abort_if($allSigns->count() < 2, 404);
            $picked = $allSigns->shuffle()->take(4)->values();
            $questions = collect([$this->matchQuestion($picked)]);
        } else {
            $readyIndex = Sign::cameraReadyIndex();
            $targetTotal = min(5, $allSigns->count());
            $cameraCandidates = $allSigns->filter(fn (Sign $s) => $s->isCameraReady($readyIndex))->values();
            $cameraGoal = min(2, $cameraCandidates->count(), max(0, $targetTotal - 1));

            $cameraSigns = $cameraCandidates->shuffle()->take($cameraGoal);
            $cameraSignIds = $cameraSigns->pluck('id')->all();

            $choiceSigns = $allSigns
                ->whereNotIn('id', $cameraSignIds)
                ->shuffle()
                ->take(max(0, $targetTotal - $cameraSigns->count()));

            // Choice questions first, followed by consecutive camera questions so webcam opens once
            $choiceQuestions = $choiceSigns->map(fn (Sign $s) => $this->choiceQuestion($s, $allSigns));
            $cameraQuestions = $cameraSigns->map(fn (Sign $s) => $this->cameraQuestion($s, $allSigns));
            $questions = $choiceQuestions->concat($cameraQuestions)->values();
        }

        $titlePrefix = match ($mode) {
            'spelling' => 'Mengeja: ',
            'match' => 'Padan Pasangan: ',
            default => 'Kuiz: ',
        };

        return view('quiz.play', [
            'student' => $student,
            'title' => $titlePrefix.$category->name,
            'questions' => $questions,
            'mode' => $mode,
            'hasCameraQuestions' => $questions->contains(fn ($q) => ($q['type'] ?? null) === 'camera'),
            'submitUrl' => route('quiz.submit', $category),
            'replayUrl' => route('quiz.play', ['category' => $category, 'mode' => $mode]),
        ]);
    }

    public function playExercise(Exercise $exercise): View
    {
        $student = Auth::guard('student')->user();
        $this->authorizeExercise($student, $exercise);

        $items = $exercise->items ?? [];

        if ($exercise->type === Exercise::TYPE_SPELLING) {
            $questions = collect($items)->shuffle()->map(function ($word) {
                $sign = Sign::whereRaw('UPPER(word) = ?', [Str::upper($word)])->first();

                return $this->spellQuestion($word, $sign);
            })->values();
        } else {
            $cameraIdSet = array_flip($exercise->cameraItemIds());
            $signs = Sign::whereIn('id', $items)->get()->shuffle();
            $siblingsByCat = Sign::whereIn('category_id', $signs->pluck('category_id')->unique())
                ->get()
                ->groupBy('category_id');

            $choiceQuestions = collect();
            $cameraQuestions = collect();

            foreach ($signs as $s) {
                $siblings = $siblingsByCat->get($s->category_id, collect([$s]));
                $optionPool = $siblings->count() >= 4
                    ? $siblings
                    : $siblings->concat($signs)->unique('id');
                if (isset($cameraIdSet[$s->id])) {
                    $cameraQuestions->push($this->cameraQuestion($s, $optionPool));
                } else {
                    $choiceQuestions->push($this->choiceQuestion($s, $optionPool));
                }
            }

            // Place choice questions first, then camera questions consecutively
            $questions = $choiceQuestions->concat($cameraQuestions)->values();
        }

        abort_if($questions->isEmpty(), 404);

        return view('quiz.play', [
            'student' => $student,
            'title' => 'Latihan: '.$exercise->title,
            'questions' => $questions,
            'mode' => $exercise->type === Exercise::TYPE_SPELLING ? 'spelling' : 'choice',
            'hasCameraQuestions' => $questions->contains(fn ($q) => ($q['type'] ?? null) === 'camera'),
            'submitUrl' => route('quiz.exercise.submit', $exercise),
            'replayUrl' => route('quiz.exercise', $exercise),
        ]);
    }

    public function submit(Request $request, Category $category): JsonResponse
    {
        abort_unless($category->is_active, 404);

        $student = Auth::guard('student')->user();

        $data = $request->validate([
            'score' => ['required', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'min:1'],
            'mode' => ['nullable', 'in:choice,spelling,match'],
        ]);

        $stars = $this->starsFor($data['score'], $data['total']);

        QuizAttempt::create([
            'student_id' => $student->id,
            'category_id' => $category->id,
            'score' => $data['score'],
            'total' => $data['total'],
            'stars' => $stars,
            'mode' => $data['mode'] ?? 'choice',
        ]);

        return $this->rewardResponse($student, $stars, $data['score'], $data['total']);
    }

    public function submitExercise(Request $request, Exercise $exercise): JsonResponse
    {
        $student = Auth::guard('student')->user();
        $this->authorizeExercise($student, $exercise);

        $data = $request->validate([
            'score' => ['required', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'min:1'],
        ]);

        $stars = $this->starsFor($data['score'], $data['total']);

        ExerciseAttempt::create([
            'student_id' => $student->id,
            'exercise_id' => $exercise->id,
            'score' => $data['score'],
            'total' => $data['total'],
            'stars' => $stars,
        ]);

        return $this->rewardResponse($student, $stars, $data['score'], $data['total']);
    }

    // ------------------------------------------------------------------

    /** Signs whose word can be spelled with letter tiles (2-10 letters). */
    private function spellableSigns(Collection $signs): Collection
    {
        return $signs->filter(function (Sign $s) {
            $len = strlen($this->letters($s->word));

            return $len >= 2 && $len <= 10;
        })->values();
    }

    private function letters(string $word): string
    {
        return Str::upper(preg_replace('/[^A-Za-z]/', '', Str::ascii($word)));
    }

    private function choiceQuestion(Sign $sign, Collection $pool): array
    {
        $wrong = $pool->where('id', '!=', $sign->id)->shuffle()->take(3)->pluck('word')->all();
        $options = array_merge([$sign->word], $wrong);
        shuffle($options);

        return [
            'type' => 'choice',
            'id' => $sign->id,
            'label' => strtoupper($sign->label),
            'word' => $sign->word,
            'meaning_en' => $sign->meaning_en,
            'video' => $sign->video,
            'image' => $sign->image,
            'is_static' => (bool) $sign->is_static,
            'options' => $options,
        ];
    }

    private function cameraQuestion(Sign $sign, Collection $pool): array
    {
        $wrong = $pool->where('id', '!=', $sign->id)->shuffle()->take(3)->pluck('word')->all();
        $options = array_merge([$sign->word], $wrong);
        shuffle($options);

        return [
            'type' => 'camera',
            'id' => $sign->id,
            'label' => strtoupper($sign->label),
            'word' => $sign->word,
            'meaning_en' => $sign->meaning_en,
            'video' => $sign->video,
            'image' => $sign->image,
            'instructions' => $sign->instructions,
            'is_static' => (bool) $sign->is_static,
            'options' => $options,
        ];
    }

    private function spellQuestion(string $word, ?Sign $sign): array
    {
        $letters = $this->letters($word);
        $tiles = str_split($letters);

        // Add up to 2 distractor letters so tiles are not trivially the answer
        $alphabet = array_values(array_diff(range('A', 'Z'), $tiles));
        shuffle($alphabet);
        $tiles = array_merge($tiles, array_slice($alphabet, 0, 2));
        shuffle($tiles);

        return [
            'type' => 'spell',
            'id' => $sign?->id,
            'word' => $letters,
            'display' => $word,
            'meaning_en' => $sign?->meaning_en,
            'video' => $sign?->video,
            'image' => $sign?->image,
            'tiles' => $tiles,
        ];
    }

    private function matchQuestion(Collection $signs): array
    {
        $items = $signs->values()->map(fn (Sign $s, int $idx) => [
            'id' => $s->id,
            'slot' => $idx + 1,
            'label' => strtoupper($s->label),
            'word' => $s->word,
            'meaning_en' => $s->meaning_en,
            'video' => $s->video,
            'image' => $s->image,
            'is_static' => (bool) $s->is_static,
        ])->all();

        $options = $signs->shuffle()->values()->map(fn (Sign $s) => [
            'id' => $s->id,
            'word' => $s->word,
            'meaning_en' => $s->meaning_en,
        ])->all();

        return [
            'type' => 'match',
            'items' => $items,
            'options' => $options,
        ];
    }

    private function starsFor(int $score, int $total): int
    {
        $ratio = $total > 0 ? $score / $total : 0;

        return match (true) {
            $ratio >= 0.8 => 3,
            $ratio >= 0.5 => 2,
            $ratio > 0 => 1,
            default => 0,
        };
    }

    private function rewardResponse($student, int $stars, int $score, int $total): JsonResponse
    {
        if ($stars > 0) {
            $student->increment('stars', $stars);
        }

        return response()->json([
            'success' => true,
            'stars' => $stars,
            'score' => $score,
            'total' => $total,
            'total_stars' => $student->fresh()->stars,
            'message' => $stars === 3
                ? 'Luar biasa! 🌟 3 Bintang penuh!'
                : ($stars === 2 ? 'Hebat! 🌟 2 Bintang!' : 'Bagus! Teruskan mencuba!'),
        ]);
    }

    private function computeStreakDays($student): int
    {
        $dates = collect()
            ->merge($student->quizAttempts()->pluck('created_at'))
            ->merge($student->exerciseAttempts()->pluck('created_at'))
            ->merge($student->progress()->whereNotNull('updated_at')->pluck('updated_at'))
            ->filter()
            ->map(fn ($dt) => $dt->copy()->startOfDay()->toDateString())
            ->unique()
            ->sortDesc()
            ->values();

        if ($dates->isEmpty()) {
            return 0;
        }

        $today = now()->startOfDay();
        $latest = \Illuminate\Support\Carbon::parse($dates->first())->startOfDay();
        if ($latest->diffInDays($today) > 1) {
            return 0;
        }

        $streak = 0;
        $cursor = $latest->copy();
        foreach ($dates as $d) {
            if ($d === $cursor->toDateString()) {
                $streak++;
                $cursor->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }

    private function authorizeExercise($student, Exercise $exercise): void
    {
        $allowed = $exercise->is_active
            && $student->guardians()->whereKey($exercise->user_id)->exists();

        abort_unless($allowed, 403, 'Latihan ini tidak tersedia untuk anda.');
    }
}
