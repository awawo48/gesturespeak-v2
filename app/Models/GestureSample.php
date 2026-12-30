<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['label', 'sample_type', 'features', 'user_id'])]
class GestureSample extends Model
{
    protected function casts(): array
    {
        return [
            'features' => 'array',
        ];
    }

    public function scopeStatic($query)
    {
        return $query->where('sample_type', 'static');
    }

    public function scopeSequence($query)
    {
        return $query->where('sample_type', 'sequence');
    }

    public function scopeSteps($query)
    {
        return $query->where('sample_type', 'steps');
    }

    /**
     * Aggregate sample counts by UPPER(label) and sample_type in a single SQL query.
     *
     * @return array{
     *     static: array<string, int>,
     *     sequence: array<string, int>,
     *     steps: array<string, int>,
     *     by_label: array<string, array{static: int, sequence: int, steps: int, total: int}>,
     *     totals: array{static: int, sequence: int, steps: int, all: int}
     * }
     */
    public static function countsByType(): array
    {
        $rows = self::query()
            ->selectRaw('UPPER(label) as lbl, sample_type, COUNT(*) as total')
            ->groupBy('lbl', 'sample_type')
            ->orderBy('lbl')
            ->get();

        $static = [];
        $sequence = [];
        $steps = [];
        $byLabel = [];
        $totals = ['static' => 0, 'sequence' => 0, 'steps' => 0, 'all' => 0];

        foreach ($rows as $row) {
            $lbl = (string) $row->lbl;
            $type = (string) $row->sample_type;
            $count = (int) $row->total;

            if (! isset($byLabel[$lbl])) {
                $byLabel[$lbl] = ['static' => 0, 'sequence' => 0, 'steps' => 0, 'total' => 0];
            }

            if ($type === 'sequence') {
                $sequence[$lbl] = ($sequence[$lbl] ?? 0) + $count;
                $byLabel[$lbl]['sequence'] += $count;
                $totals['sequence'] += $count;
            } elseif ($type === 'steps') {
                $steps[$lbl] = ($steps[$lbl] ?? 0) + $count;
                $byLabel[$lbl]['steps'] += $count;
                $totals['steps'] += $count;
            } else {
                $static[$lbl] = ($static[$lbl] ?? 0) + $count;
                $byLabel[$lbl]['static'] += $count;
                $totals['static'] += $count;
            }

            $byLabel[$lbl]['total'] += $count;
            $totals['all'] += $count;
        }

        ksort($static);
        ksort($sequence);
        ksort($steps);

        return [
            'static' => $static,
            'sequence' => $sequence,
            'steps' => $steps,
            'by_label' => $byLabel,
            'totals' => $totals,
        ];
    }

    /**
     * Wrist-relative + scale-invariant normalisation (same as train_model.py and
     * public/js/gesture-ai.js). Idempotent: normalising already-normalised data
     * returns the same numbers, so raw and exported CSVs can both be imported.
     *
     * Supports:
     * - 63 numbers: 21 primary hand landmarks * (x, y, z)
     * - 78 numbers: 63 primary hand + 15 normalised face/trajectory context
     * - 146 numbers: 78 v1 features + 63 second hand + 5 two-hand/pose context flags
     *
     * @param  array<int, float>  $features  63, 78 or 146 numbers
     * @return array<int, float>
     */
    public static function normalise(array $features): array
    {
        $features = array_map('floatval', array_values($features));
        $handNorm = self::normaliseHandSlice(array_slice($features, 0, 63));

        $count = count($features);
        if ($count < 78) {
            return $handNorm;
        }

        $faceNorm = self::clampSlice(array_slice($features, 63, 15), -2.5, 2.5);
        $base78 = array_merge($handNorm, $faceNorm);

        if ($count < 146) {
            return $base78;
        }

        $hand2Norm = self::normaliseHandSlice(array_slice($features, 78, 63));
        $dwiNorm = self::clampSlice(array_slice($features, 141, 5), -3.0, 3.0);

        return array_merge($base78, $hand2Norm, $dwiNorm);
    }

    /**
     * Wrist-relative + scale-invariant normalisation for one 21-landmark hand slice (63 floats).
     * Returns exact zeros when all landmarks are absent (e.g. inactive second hand).
     *
     * @param  array<int, float>  $slice
     * @return array<int, float>
     */
    private static function normaliseHandSlice(array $slice): array
    {
        if (count($slice) < 63) {
            $slice = array_pad($slice, 63, 0.0);
        }

        [$ox, $oy, $oz] = [$slice[0], $slice[1], $slice[2]];
        $rel = [];
        $maxAbs = 0.0;

        for ($i = 0; $i < 21; $i++) {
            foreach ([$ox, $oy, $oz] as $axis => $origin) {
                $v = $slice[$i * 3 + $axis] - $origin;
                $rel[] = $v;
                $maxAbs = max($maxAbs, abs($v));
            }
        }

        if ($maxAbs <= 1e-6) {
            return array_fill(0, 63, 0.0);
        }

        return array_map(fn ($v) => round($v / $maxAbs, 5), $rel);
    }

    /**
     * Clamp and round a context feature slice safely.
     *
     * @param  array<int, float>  $slice
     * @return array<int, float>
     */
    private static function clampSlice(array $slice, float $min, float $max): array
    {
        return array_map(
            fn ($v) => round(max($min, min($max, (float) $v)), 5),
            $slice
        );
    }

    /**
     * Normalise an array of sequence frames (each frame is 63, 78 or 146 numbers).
     *
     * @param  array<int, array<int, float>>  $frames
     * @return array<int, array<int, float>>
     */
    public static function normaliseSequence(array $frames): array
    {
        return array_map(fn ($frame) => self::normalise($frame), $frames);
    }

    /**
     * Normalise an ordered list of keyframe steps (each: { name?, f: float[63..146] }).
     *
     * @param  array<int, array{name?: ?string, f: array<int, float>}>  $steps
     * @return array<int, array{name: string, f: array<int, float>}>
     */
    public static function normaliseSteps(array $steps): array
    {
        $out = [];
        foreach (array_values($steps) as $i => $step) {
            $name = trim((string) ($step['name'] ?? ''));
            $out[] = [
                'name' => $name !== '' ? mb_substr($name, 0, 40) : 'Langkah '.($i + 1),
                'f' => self::normalise($step['f']),
            ];
        }

        return $out;
    }
}
