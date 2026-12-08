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

    /**
     * Build a fast lookup index of labels ready for strict camera quiz recognition,
     * separated by static (KNN / geometry) and dynamic (DTW / step sequence / J-Z tracker).
     *
     * @return array{static: array<string, true>, dynamic: array<string, true>}
     */
    public static function cameraReadyIndex(): array
    {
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
