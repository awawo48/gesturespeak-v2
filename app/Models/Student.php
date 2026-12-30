<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/**
 * Child learner (Option 1 login: Student Code + PIN).
 */
#[Fillable(['student_code', 'name', 'age', 'pin', 'avatar', 'stars', 'created_by', 'teacher_note', 'teacher_note_by', 'teacher_note_updated_at', 'assigned_category_id'])]
#[Hidden(['pin', 'remember_token'])]
class Student extends Authenticatable
{
    /** Legacy emoji avatars kept for backwards-compatible validation/tests. */
    public const AVATARS = [
        'lion' => '🦁', 'rabbit' => '🐰', 'panda' => '🐼', 'tiger' => '🐯',
        'frog' => '🐸', 'monkey' => '🐵', 'fox' => '🦊', 'koala' => '🐨',
        'cat' => '🐱', 'dog' => '🐶', 'owl' => '🦉', 'unicorn' => '🦄',
    ];

    /** Official Sign Cilik Pixel v2 character avatars (public/media/avatars/). */
    public const PIXEL_AVATARS = [
        'adam' => ['name' => 'Adam', 'bg' => '#e0f2fe', 'head' => 'media/avatars/avatar-adam-head.svg', 'full' => 'media/avatars/avatar-adam-normal.svg'],
        'aisyah' => ['name' => 'Aisyah', 'bg' => '#fce7f3', 'head' => 'media/avatars/avatar-aisyah-head.svg', 'full' => 'media/avatars/avatar-aisyah-normal.svg'],
        'arjun' => ['name' => 'Arjun', 'bg' => '#fef3c7', 'head' => 'media/avatars/avatar-arjun-head.svg', 'full' => 'media/avatars/avatar-arjun.svg'],
        'danish' => ['name' => 'Danish', 'bg' => '#dbeafe', 'head' => 'media/avatars/avatar-danish-head.svg', 'full' => 'media/avatars/avatar-danish-normal.svg'],
        'elena' => ['name' => 'Elena', 'bg' => '#f3e8ff', 'head' => 'media/avatars/avatar-elena-head.svg', 'full' => 'media/avatars/avatar-elena.svg'],
        'elvin' => ['name' => 'Elvin', 'bg' => '#dcfce7', 'head' => 'media/avatars/avatar-elvin-head.svg', 'full' => 'media/avatars/avatar-elvin.svg'],
        'faris' => ['name' => 'Faris', 'bg' => '#e0f2fe', 'head' => 'media/avatars/avatar-faris-head.svg', 'full' => 'media/avatars/avatar-faris-normal.svg'],
        'hana' => ['name' => 'Hana', 'bg' => '#fce7f3', 'head' => 'media/avatars/avatar-hana-head.svg', 'full' => 'media/avatars/avatar-hana-normal.svg'],
        'kavya' => ['name' => 'Kavya', 'bg' => '#fef3c7', 'head' => 'media/avatars/avatar-kavya-head.svg', 'full' => 'media/avatars/avatar-kavya-normal.svg'],
        'mei' => ['name' => 'Mei', 'bg' => '#fee2e2', 'head' => 'media/avatars/avatar-mei-head.svg', 'full' => 'media/avatars/avatar-mei-normal.svg'],
        'rayyan' => ['name' => 'Rayyan', 'bg' => '#dcfce7', 'head' => 'media/avatars/avatar-rayyan-head.svg', 'full' => 'media/avatars/avatar-rayyan-normal.svg'],
        'wei' => ['name' => 'Wei', 'bg' => '#e0e7ff', 'head' => 'media/avatars/avatar-wei-head.svg', 'full' => 'media/avatars/avatar-wei.svg'],
    ];

    /** Six featured Pixel v2 avatars shown in student profile & parent child forms. */
    public const SHOWCASE_AVATAR_KEYS = ['adam', 'aisyah', 'mei', 'kavya', 'elvin', 'elena'];

    /** Playable arcade sprite catalogue (public/media/avatars/game/). */
    public const GAME_AVATARS = [
        'faris' => ['name' => 'Adam', 'outfit' => 'Baju Biru'],
        'aisyah' => ['name' => 'Aisyah', 'outfit' => 'Tudung Biru'],
        'elena' => ['name' => 'Elena', 'outfit' => 'Overalls Biru'],
        'wei' => ['name' => 'Wei', 'outfit' => 'Topi Merah'],
        'mei' => ['name' => 'Mei', 'outfit' => 'Dress Merah Jambu'],
        'elvin' => ['name' => 'Elvin', 'outfit' => 'Baju Hijau'],
        'kavya' => ['name' => 'Kavya', 'outfit' => 'Bintang Kuning'],
        'arjun' => ['name' => 'Arjun', 'outfit' => 'Topi Jalur'],
    ];

    /** Maps Pixel v2 keys that lack a dedicated arcade sprite to their closest sprite. */
    public const PIXEL_TO_GAME_AVATAR_MAP = [
        'adam' => 'faris',
        'danish' => 'faris',
        'hana' => 'mei',
        'rayyan' => 'elvin',
    ];

    /** Seamless mapping from legacy animal avatar keys to Pixel v2 avatars. */
    public const LEGACY_AVATAR_MAP = [
        'lion' => 'adam',
        'rabbit' => 'aisyah',
        'panda' => 'mei',
        'tiger' => 'arjun',
        'frog' => 'elvin',
        'monkey' => 'faris',
        'fox' => 'danish',
        'koala' => 'hana',
        'cat' => 'kavya',
        'dog' => 'rayyan',
        'owl' => 'wei',
        'unicorn' => 'elena',
    ];

    /** All accepted avatar keys for form validation (Pixel v2 + legacy). */
    public static function validAvatarKeys(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(self::PIXEL_AVATARS),
            array_keys(self::AVATARS),
        )));
    }

    protected function casts(): array
    {
        return [
            'pin' => 'hashed',
            'teacher_note_updated_at' => 'datetime',
        ];
    }

    /** Laravel auth uses this column as the "password". */
    public function getAuthPasswordName(): string
    {
        return 'pin';
    }

    public function getAuthPassword(): string
    {
        return $this->pin;
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'student_guardians')
            ->withPivot(['relationship', 'is_auto_assigned'])
            ->withTimestamps();
    }

    public function progress(): HasMany
    {
        return $this->hasMany(SignProgress::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function exerciseAttempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    public function gameAttempts(): HasMany
    {
        return $this->hasMany(GameAttempt::class);
    }

    /** Active teacher-made exercises from teachers linked to this student. */
    public function teacherExercises()
    {
        $teacherIds = $this->guardians()->where('users.role', User::ROLE_TEACHER)->pluck('users.id');

        return Exercise::with('teacher')
            ->whereIn('user_id', $teacherIds)
            ->where('is_active', true)
            ->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function teacherReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_note_by');
    }

    /** Weekly homework module assigned by a teacher. */
    public function assignedCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'assigned_category_id');
    }

    /** True when the given adult created this profile (may delete it). */
    public function isCreatedBy(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }

    public function avatarEmoji(): string
    {
        return self::AVATARS[$this->avatar] ?? '🙂';
    }

    public function pixelAvatarKey(): string
    {
        $raw = strtolower(trim((string) $this->avatar));
        if (isset(self::PIXEL_AVATARS[$raw])) {
            return $raw;
        }
        if (isset(self::LEGACY_AVATAR_MAP[$raw])) {
            return self::LEGACY_AVATAR_MAP[$raw];
        }

        return 'adam';
    }

    public function avatarUrl(bool $full = false): string
    {
        $meta = self::PIXEL_AVATARS[$this->pixelAvatarKey()];

        return asset($full ? $meta['full'] : $meta['head']);
    }

    public function avatarBg(): string
    {
        return self::PIXEL_AVATARS[$this->pixelAvatarKey()]['bg'];
    }

    public function avatarLabel(): string
    {
        return self::PIXEL_AVATARS[$this->pixelAvatarKey()]['name'];
    }

    /** Resolve the arcade sprite slug for this student (with optional query override). */
    public function gameAvatarKey(?string $requested = null): string
    {
        $reqKey = strtolower(trim((string) $requested));
        if ($reqKey !== '' && array_key_exists($reqKey, self::GAME_AVATARS)) {
            return $reqKey;
        }

        $pixelKey = $this->pixelAvatarKey();
        if (array_key_exists($pixelKey, self::GAME_AVATARS)) {
            return $pixelKey;
        }

        return self::PIXEL_TO_GAME_AVATAR_MAP[$pixelKey] ?? 'faris';
    }

    /**
     * Canonical consecutive active-day streak across all 4 student activity tables
     * (sign practice, quizzes, teacher exercises, arcade games).
     */
    public function streakDays(): int
    {
        $dates = collect()
            ->merge($this->progress()->whereNotNull('updated_at')->pluck('updated_at'))
            ->merge($this->quizAttempts()->whereNotNull('created_at')->pluck('created_at'))
            ->merge($this->exerciseAttempts()->whereNotNull('created_at')->pluck('created_at'))
            ->merge($this->gameAttempts()->whereNotNull('created_at')->pluck('created_at'))
            ->filter()
            ->map(fn ($dt) => \Illuminate\Support\Carbon::parse($dt)->toDateString())
            ->unique()
            ->sortDesc()
            ->values();

        if ($dates->isEmpty()) {
            return 0;
        }

        $cursor = now()->startOfDay();
        if (! $dates->contains($cursor->toDateString()) && $dates->contains($cursor->copy()->subDay()->toDateString())) {
            $cursor->subDay();
        }

        $streak = 0;
        while ($dates->contains($cursor->toDateString())) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }

    /** Generates a unique, easy-to-read code such as ADAM-4821. */
    public static function generateCode(string $name): string
    {
        $prefix = Str::upper(Str::limit(preg_replace('/[^A-Za-z]/', '', Str::ascii($name)) ?: 'KID', 4, ''));

        do {
            $code = $prefix.'-'.random_int(1000, 9999);
        } while (self::where('student_code', $code)->exists());

        return $code;
    }

    /**
     * Overall and per-category completion percentages.
     * A sign counts as "done" when it is mastered (static) or viewed (dynamic).
     *
     * @return array{overall:int, categories:array<int, array{name:string, icon:?string, color:string, done:int, total:int, percent:int}>}
     */
    public function progressSummary(?\Illuminate\Support\Collection $categories = null, ?\Illuminate\Support\Collection $progressBySign = null): array
    {
        $categories = $categories ?? Category::active()->withCount('signs')->with('signs:id,category_id,is_static')->orderBy('sort_order')->get();
        $progress = $progressBySign ?? $this->progress()->get()->keyBy('sign_id');

        $rows = [];
        $doneAll = 0;
        $totalAll = 0;

        foreach ($categories as $category) {
            $done = $category->signs->filter(function ($sign) use ($progress) {
                $p = $progress->get($sign->id);

                return $p && ($p->mastered || (! $sign->is_static && $p->viewed_at));
            })->count();

            $total = $category->signs_count;
            $doneAll += $done;
            $totalAll += $total;

            $rows[] = [
                'name' => $category->name,
                'icon' => $category->icon,
                'color' => $category->color,
                'done' => $done,
                'total' => $total,
                'percent' => $total ? (int) round($done / $total * 100) : 0,
            ];
        }

        return [
            'overall' => $totalAll ? (int) round($doneAll / $totalAll * 100) : 0,
            'categories' => $rows,
        ];
    }
}
