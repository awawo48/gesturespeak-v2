<?php

namespace App\Http\Controllers;

use App\Models\GameAttempt;
use App\Models\GestureSample;
use App\Models\Sign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GameController extends Controller
{
    public const GEOMETRIC_STATIC_LABELS = [
        'A', 'B', 'C', 'D', 'I', 'L', 'V', 'W', 'Y', '1', '2', '3', '5',
    ];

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

    public const STAGE_META = [
        'huruf' => [
            'title' => 'Huruf Pantas',
            'subtitle' => 'Tembak buih abjad BIM di langit menggunakan bentuk jari satu tangan.',
            'icon' => 'abjad-nombor',
            'accent' => '#0284c7',
        ],
        'nombor' => [
            'title' => 'Nombor Bintang',
            'subtitle' => 'Kira dan tembak buih nombor BIM bersama avatar anda.',
            'icon' => 'bintang-kuiz',
            'accent' => '#eab308',
        ],
        'campuran' => [
            'title' => 'Campuran BIM',
            'subtitle' => 'Gabungan huruf, nombor, serta isyarat ucapan & perkataan harian BIM.',
            'icon' => 'trofi',
            'accent' => '#059669',
        ],
    ];

    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();
        $selectedAvatar = $this->resolveAvatarForStudent($student, $request->query('avatar'));

        $bestByStage = $student->gameAttempts()
            ->selectRaw('stage, MAX(stars) as best_stars, MAX(score) as best_score, COUNT(*) as attempt_count')
            ->groupBy('stage')
            ->get()
            ->keyBy('stage');

        $stages = collect(self::STAGE_META)->map(function (array $meta, string $key) use ($bestByStage) {
            $pool = $this->buildStagePool($key);
            $rec = $bestByStage->get($key);

            return [
                ...$meta,
                'key' => $key,
                'pool_count' => $pool->count(),
                'best_stars' => $rec ? (int) $rec->best_stars : 0,
                'best_score' => $rec ? (int) $rec->best_score : 0,
                'attempt_count' => $rec ? (int) $rec->attempt_count : 0,
            ];
        });

        return view('game.index', [
            'student' => $student,
            'stages' => $stages,
            'avatars' => $this->avatarCatalogue(),
            'selectedAvatar' => $selectedAvatar,
        ]);
    }

    public function play(Request $request, string $stage): View
    {
        abort_unless(array_key_exists($stage, self::STAGE_META), 404);

        $student = Auth::guard('student')->user();
        $pool = $this->buildStagePool($stage);
        abort_if($pool->isEmpty(), 404);

        $selectedAvatar = $this->resolveAvatarForStudent($student, $request->query('avatar'));
        $catalogue = $this->avatarCatalogue();

        return view('game.play', [
            'student' => $student,
            'stage' => $stage,
            'stageMeta' => self::STAGE_META[$stage],
            'pool' => $pool->values(),
            'selectedAvatar' => $selectedAvatar,
            'avatarMeta' => $catalogue[$selectedAvatar],
        ]);
    }

    /**
     * Maps the student's registered account avatar to its pixel game sprite.
     */
    private function resolveAvatarForStudent($student, ?string $requested = null): string
    {
        $reqKey = strtolower(trim((string) $requested));
        if ($reqKey !== '' && array_key_exists($reqKey, self::GAME_AVATARS)) {
            return $reqKey;
        }

        $key = strtolower(trim((string) ($student?->avatar ?? '')));
        if (array_key_exists($key, self::GAME_AVATARS)) {
            return $key;
        }

        $accountAvatarMap = [
            'lion' => 'faris',
            'rabbit' => 'aisyah',
            'panda' => 'wei',
            'tiger' => 'elvin',
            'frog' => 'arjun',
            'monkey' => 'faris',
            'fox' => 'elena',
            'koala' => 'mei',
            'cat' => 'kavya',
            'dog' => 'elvin',
            'owl' => 'aisyah',
            'unicorn' => 'elena',
        ];

        return $accountAvatarMap[$key] ?? 'faris';
    }

    private function avatarCatalogue(): array
    {
        $out = [];
        $frames = ['idle', 'side', 'move', 'back', 'fire'];
        foreach (self::GAME_AVATARS as $slug => $meta) {
            $entry = [
                'slug' => $slug,
                'name' => $meta['name'],
                'outfit' => $meta['outfit'],
            ];
            foreach ($frames as $frame) {
                $rel = "media/avatars/game/{$slug}-{$frame}.svg";
                $full = public_path($rel);
                $ver = is_file($full) ? filemtime($full) : 1;
                $entry[$frame] = "{$rel}?v={$ver}";
            }
            $out[$slug] = $entry;
        }

        return $out;
    }

    public function submit(Request $request, string $stage): JsonResponse
    {
        abort_unless(array_key_exists($stage, self::STAGE_META), 404);

        $student = Auth::guard('student')->user();

        $data = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:10000'],
            'total_bubbles' => ['required', 'integer', 'in:10'],
            'popped_count' => ['required', 'integer', 'same:total_bubbles'],
            'bounce_count' => ['required', 'integer', 'min:0', 'max:1000'],
            'swapped_count' => ['required', 'integer', 'min:0', 'max:100'],
            'max_combo' => ['required', 'integer', 'min:0', 'max:10'],
        ]);

        $stars = $this->starsFor($data['bounce_count'], $data['swapped_count']);

        GameAttempt::create([
            'student_id' => $student->id,
            'stage' => $stage,
            ...$data,
            'stars' => $stars,
        ]);

        $student->increment('stars', $stars);

        return response()->json([
            'success' => true,
            'stars' => $stars,
            'score' => $data['score'],
            'max_combo' => $data['max_combo'],
            'total_stars' => $student->fresh()->stars,
            'message' => match ($stars) {
                3 => 'Luar biasa! 3 Bintang penuh!',
                2 => 'Hebat! 2 Bintang berjaya dikumpul!',
                default => 'Syabas! Teruskan bermain dan berlatih!',
            },
        ]);
    }

    /** @var array{0: array<string, true>, 1: array<string, true>}|null Per-request cache so the lobby scans samples once, not once per stage. */
    private ?array $validKeys = null;

    private function loadValidKeys(): array
    {
        if ($this->validKeys !== null) {
            return $this->validKeys;
        }

        $validStatic = [];
        $validSequence = [];

        GestureSample::select(['id', 'label', 'sample_type', 'features'])
            ->whereIn('sample_type', ['static', 'sequence'])
            ->chunkById(500, function ($rows) use (&$validStatic, &$validSequence) {
                foreach ($rows as $row) {
                    $key = $this->normKey($row->label);
                    $feat = $row->features;
                    if (! is_array($feat)) {
                        continue;
                    }
                    if ($row->sample_type === 'static' && in_array(count($feat), [63, 78], true)) {
                        $validStatic[$key] = true;
                    } elseif ($row->sample_type === 'sequence' && count($feat) >= 8) {
                        $validSequence[$key] = true;
                    }
                }
            });

        return $this->validKeys = [$validStatic, $validSequence];
    }

    public function buildStagePool(string $stage): Collection
    {
        [$validStatic, $validSequence] = $this->loadValidKeys();

        $query = Sign::with('category:id,slug')->orderBy('sort_order');
        $query->whereHas('category', function ($q) use ($stage) {
            $q->where('is_active', true);
            if ($stage === 'huruf' || $stage === 'nombor') {
                $q->where('slug', $stage);
            }
        });

        return $query->get()->map(function (Sign $sign) use ($validStatic, $validSequence) {
            $lblKey = $this->normKey($sign->label);
            $wordKey = $this->normKey($sign->word);
            $aiKey = null;

            if ($sign->is_static) {
                if (isset($validStatic[$lblKey]) || in_array($lblKey, self::GEOMETRIC_STATIC_LABELS, true)) {
                    $aiKey = $lblKey;
                } elseif (isset($validStatic[$wordKey])) {
                    $aiKey = $wordKey;
                }
            } else {
                if (isset($validSequence[$lblKey])) {
                    $aiKey = $lblKey;
                } elseif (isset($validSequence[$wordKey])) {
                    $aiKey = $wordKey;
                }
            }

            if (! $aiKey) {
                return null;
            }

            return [
                'id' => $sign->id,
                'ai_key' => $aiKey,
                'label' => $sign->label,
                'word' => $sign->word,
                'meaning_en' => $sign->meaning_en,
                'is_static' => (bool) $sign->is_static,
                'image' => $sign->image ? asset($sign->image) : null,
                'video' => $sign->video ? asset($sign->video) : null,
                'instructions' => $sign->instructions,
            ];
        })->filter()->values();
    }

    public function starsFor(int $bounceCount, int $swappedCount): int
    {
        if ($bounceCount === 0 && $swappedCount === 0) {
            return 3;
        }
        if ($bounceCount <= 1 && $swappedCount <= 1) {
            return 2;
        }

        return 1;
    }

    private function normKey(string $value): string
    {
        return Str::upper((string) preg_replace('/\s+/', '_', trim($value)));
    }
}
