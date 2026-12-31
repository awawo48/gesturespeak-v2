<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'label', 'word', 'meaning_en', 'video', 'image', 'instructions', 'is_static', 'sort_order'])]
class Sign extends Model
{
    /**
     * Static signs with reliable built-in geometric recognition even without DB samples.
     */
    public const BUILTIN_STATIC_CAMERA_LABELS = [
        'A', 'B', 'C', 'D', 'I', 'L', 'V', 'W', 'Y',
        '1', '2', '3', '5',
    ];

    /**
     * Dynamic signs with reliable built-in motion trackers even without DB clips.
     */
    public const BUILTIN_DYNAMIC_CAMERA_LABELS = ['J', 'Z'];

    protected function casts(): array
    {
        return [
            'is_static' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** True if this sign has an external http(s) video URL or an existing local video file. */
    public function hasVideo(): bool
    {
        $video = trim((string) $this->video);
        if ($video === '') {
            return false;
        }

        if (str_starts_with($video, 'http://') || str_starts_with($video, 'https://')) {
            return true;
        }

        return file_exists(public_path($video));
    }

    /** Browser-ready video URL (returns external http(s) URL as-is, or asset() for local paths). */
    public function videoUrl(): ?string
    {
        $video = trim((string) $this->video);
        if ($video === '') {
            return null;
        }

        if (str_starts_with($video, 'http://') || str_starts_with($video, 'https://')) {
            return $video;
        }

        return asset($video);
    }

    public static function normKey(string $value): string
    {
        return strtoupper((string) preg_replace('/\s+/', '_', trim($value)));
    }

    /**
     * Build a fast lookup index of labels ready for camera recognition,
     * separated by static (KNN / geometry) and dynamic (DTW / step sequence / J-Z tracker).
     *
     * When $strictFeatures is true (arcade game mode), validates raw feature vector shapes
     * (static: 63/78 floats; sequence: >=8 frames) and excludes step-only/J-Z built-ins.
     *
     * @return array{static: array<string, true>, dynamic: array<string, true>}
     */
    public static function cameraReadyIndex(bool $strictFeatures = false): array
    {
        if ($strictFeatures) {
            $validStatic = array_fill_keys(self::BUILTIN_STATIC_CAMERA_LABELS, true);
            $validSequence = [];

            GestureSample::select(['id', 'label', 'sample_type', 'features'])
                ->whereIn('sample_type', ['static', 'sequence'])
                ->chunkById(500, function ($rows) use (&$validStatic, &$validSequence) {
                    foreach ($rows as $row) {
                        $key = self::normKey((string) $row->label);
                        $feat = $row->features;
                        if ($key === '' || ! is_array($feat)) {
                            continue;
                        }
                        if ($row->sample_type === 'static' && in_array(count($feat), [63, 78], true)) {
                            $validStatic[$key] = true;
                        } elseif ($row->sample_type === 'sequence' && count($feat) >= 8) {
                            $validSequence[$key] = true;
                        }
                    }
                });

            return [
                'static' => $validStatic,
                'dynamic' => $validSequence,
            ];
        }

        $staticLabels = GestureSample::query()
            ->where('sample_type', 'static')
            ->distinct()
            ->pluck('label')
            ->map(fn ($label) => strtoupper(trim((string) $label)))
            ->filter()
            ->merge(self::BUILTIN_STATIC_CAMERA_LABELS)
            ->unique()
            ->all();

        $dynamicLabels = GestureSample::query()
            ->whereIn('sample_type', ['sequence', 'steps'])
            ->distinct()
            ->pluck('label')
            ->map(fn ($label) => strtoupper(trim((string) $label)))
            ->filter()
            ->merge(self::BUILTIN_DYNAMIC_CAMERA_LABELS)
            ->unique()
            ->all();

        return [
            'static' => array_fill_keys($staticLabels, true),
            'dynamic' => array_fill_keys($dynamicLabels, true),
        ];
    }

    /**
     * Whether this sign can be reliably verified in camera quiz mode.
     *
     * @param  array{static: array<string, true>, dynamic: array<string, true>}|null  $readyIndex
     */
    public function isCameraReady(?array $readyIndex = null): bool
    {
        $index = $readyIndex ?? self::cameraReadyIndex();
        $label = strtoupper(trim((string) $this->label));

        if ($label === '') {
            return false;
        }

        return $this->is_static
            ? isset($index['static'][$label])
            : isset($index['dynamic'][$label]);
    }
}
