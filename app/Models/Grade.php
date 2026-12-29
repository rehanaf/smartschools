<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    public const COMPONENTS = [
        'tugas' => ['label' => 'Tugas', 'weight' => 1.0 / 3.0],
        'uts' => ['label' => 'UTS', 'weight' => 1.0 / 3.0],
        'uas' => ['label' => 'UAS', 'weight' => 1.0 / 3.0],
    ];

    protected $fillable = [
        'student_id',
        'subject_id',
        'course_id',
        'quiz_id',
        'source_id',
        'academic_year',
        'semester',
        'type',
        'score',
        'max_score',
        'grade_letter',
        'note',
        'external_ref',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /**
     * Nilai akhir berbobot dari komponen yang sudah terisi.
     *
     * @param  array<string, float|null>  $scores
     */
    public static function finalScore(array $scores): ?float
    {
        $weighted = 0.0;
        $weights = 0.0;

        foreach (self::COMPONENTS as $type => $component) {
            if (($scores[$type] ?? null) === null) {
                continue;
            }

            $weighted += $scores[$type] * $component['weight'];
            $weights += $component['weight'];
        }

        return $weights > 0 ? round($weighted / $weights, 1) : null;
    }

    public static function letter(?float $score): ?string
    {
        return match (true) {
            $score === null => null,
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            default => 'D',
        };
    }
}
