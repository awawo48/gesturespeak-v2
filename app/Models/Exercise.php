<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Teacher-made practice (Latihan): multiple-choice sign quiz (with optional camera sign questions) or word spelling.
 * - choice   : `items` = list of sign IDs, `camera_items` = subset of `items` answered via AI camera
 * - spelling : `items` = list of words (A-Z only)
 */
#[Fillable(['user_id', 'title', 'type', 'items', 'camera_items', 'is_active'])]
class Exercise extends Model
{
    public const TYPE_CHOICE = 'choice';
    public const TYPE_SPELLING = 'spelling';

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'camera_items' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    /**
     * Normalized integer sign IDs configured to use the AI camera.
     *
     * @return list<int>
     */
    public function cameraItemIds(): array
    {
        if ($this->type !== self::TYPE_CHOICE) {
            return [];
        }

        $allowed = array_map('intval', $this->items ?? []);
        $camera = array_map('intval', $this->camera_items ?? []);

        return array_values(array_unique(array_intersect($camera, $allowed)));
    }

    public function cameraCount(): int
    {
        return count($this->cameraItemIds());
    }

    public function typeLabel(): string
    {
        if ($this->type === self::TYPE_SPELLING) {
            return 'Mengeja Perkataan';
        }

        $total = count($this->items ?? []);
        $camCount = $this->cameraCount();

        if ($camCount > 0 && $total > 0 && $camCount >= $total) {
            return 'Isyarat Kamera';
        }

        if ($camCount > 0) {
            return 'Pilihan + Kamera';
        }

        return 'Pilihan Jawapan';
    }
}

