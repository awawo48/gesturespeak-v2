<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'stage', 'score', 'popped_count', 'total_bubbles', 'bounce_count', 'swapped_count', 'max_combo', 'stars'])]
class GameAttempt extends Model
{
    public const STAGES = [
        'huruf' => 'Tahap 1: Huruf Pantas',
        'nombor' => 'Tahap 2: Nombor Bintang',
        'campuran' => 'Tahap 3: Campuran BIM',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->stage] ?? ucfirst($this->stage);
    }
}
