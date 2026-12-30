<?php
declare(strict_types=1);

final class GradeScale
{
    public const MAX_GRADE_POINTS = 4.0;

    private const POINTS_BY_LETTER = [
        'A+' => 4.0,
        'A' => 4.0,
        'A-' => 3.75,
        'B+' => 3.75,
        'B' => 3.0,
        'C+' => 2.75,
        'C-' => 2.5,
        'D' => 2.0,
        'F' => 0.0,
    ];

    public static function letterForScore(float $score): string
    {
        if ($score < 0 || $score > 100) {
            throw new InvalidArgumentException('Score must be between 0 and 100.');
        }

        if ($score >= 90) {
            return 'A+';
        }
        if ($score >= 85) {
            return 'A';
        }
        if ($score >= 80) {
            return 'A-';
        }
        if ($score >= 75) {
            return 'B+';
        }
        if ($score >= 70) {
            return 'B';
        }
        if ($score >= 65) {
            return 'C+';
        }
        if ($score >= 60) {
            return 'C-';
        }
        if ($score >= 55) {
            return 'D';
        }

        return 'F';
    }

    public static function pointsForLetter(string $letter): float
    {
        if (!array_key_exists($letter, self::POINTS_BY_LETTER)) {
            throw new InvalidArgumentException('Unknown letter grade.');
        }

        return self::POINTS_BY_LETTER[$letter];
    }
}
