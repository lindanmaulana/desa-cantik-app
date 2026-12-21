<?php

namespace App\Services\Statistics;

use App\Enums\Gender;
use App\Enums\MeasurementMethod;
use App\Models\ChildGrowthLog;
use App\Models\Citizen;
use Carbon\CarbonImmutable;
use RuntimeException;

class GrowthZScoreService
{
    private const REFERENCE_VERSION = 'WHO-2006-LHFA-monthly-interpolated-v1';

    private static ?array $reference = null;

    public function assess(Citizen $citizen, ChildGrowthLog $log): array
    {
        if (!$citizen->birth_date || !$citizen->gender) {
            return $this->notAssessable('Tanggal lahir atau jenis kelamin belum tersedia.');
        }

        $gender = $citizen->gender instanceof Gender ? $citizen->gender->value : (string) $citizen->gender;
        $sex = match ($gender) {
            Gender::MALE->value => 1,
            Gender::FEMALE->value => 2,
            default => null,
        };

        if ($sex === null) {
            return $this->notAssessable('Jenis kelamin tidak sesuai referensi pertumbuhan.');
        }

        $birthDate = CarbonImmutable::parse($citizen->birth_date)->startOfDay();
        $measuredAt = CarbonImmutable::parse($log->measured_at)->startOfDay();

        if ($measuredAt->greaterThan(CarbonImmutable::today())) {
            return $this->notAssessable('Tanggal pengukuran berada di masa depan.');
        }

        $ageInterval = $birthDate->diff($measuredAt);

        if ($ageInterval->invert === 1) {
            return $this->notAssessable('Tanggal pengukuran lebih awal daripada tanggal lahir.');
        }

        $ageDays = (int) $ageInterval->days;
        $ageMonths = $ageDays / 30.4375;

        if ($ageMonths >= 60) {
            return $this->notAssessable('Referensi ini hanya berlaku untuk anak di bawah 60 bulan.');
        }

        $method = $log->measurement_method instanceof MeasurementMethod
            ? $log->measurement_method->value
            : (string) $log->measurement_method;

        if (!in_array($method, [MeasurementMethod::RECUMBENT->value, MeasurementMethod::STANDING->value], true)) {
            return $this->notAssessable('Metode pengukuran tidak dikenali.');
        }

        if ($ageMonths < 9 && $method === MeasurementMethod::STANDING->value) {
            return $this->notAssessable('Pengukuran berdiri tidak digunakan untuk anak di bawah 9 bulan.');
        }

        $height = (float) $log->height;

        if (!is_finite($height) || $height <= 0) {
            return $this->notAssessable('Tinggi badan harus berupa angka positif.');
        }

        if ($ageMonths < 24 && $method === MeasurementMethod::STANDING->value) {
            $height += 0.7;
        } elseif ($ageMonths >= 24 && $method === MeasurementMethod::RECUMBENT->value) {
            $height -= 0.7;
        }

        if ($height <= 0) {
            return $this->notAssessable('Tinggi badan setelah penyesuaian tidak valid.');
        }

        $lms = $this->interpolateReference($sex, $ageMonths);
        $zScore = $lms['l'] === 0.0
            ? log($height / $lms['m']) / $lms['s']
            : (pow($height / $lms['m'], $lms['l']) - 1) / ($lms['l'] * $lms['s']);

        if (!is_finite($zScore)) {
            return $this->notAssessable('Skor tidak dapat dihitung dari pengukuran ini.');
        }

        if ($zScore < -6 || $zScore > 6) {
            return [
                'assessable' => false,
                'status' => 'implausible',
                'z_score' => round($zScore, 2),
                'classification' => null,
                'label' => 'Di luar batas plausibilitas',
                'reason' => 'Nilai HAZ di luar rentang plausibilitas WHO (-6 sampai +6).',
                'age_days' => $ageDays,
                'age_months' => round($ageMonths, 2),
                'adjusted_height_cm' => round($height, 2),
                'reference_version' => self::REFERENCE_VERSION,
            ];
        }

        [$classification, $label] = match (true) {
            $zScore < -3 => ['severely_stunted', 'Sangat pendek (HAZ < -3)'],
            $zScore < -2 => ['stunted', 'Pendek (HAZ < -2)'],
            $zScore > 3 => ['tall', 'Tinggi di atas acuan umur (HAZ > +3)'],
            default => ['not_stunted', 'Dalam rentang acuan umur (-2 sampai +3)'],
        };

        return [
            'assessable' => true,
            'status' => 'valid',
            'z_score' => round($zScore, 2),
            'classification' => $classification,
            'label' => $label,
            'reason' => null,
            'age_days' => $ageDays,
            'age_months' => round($ageMonths, 2),
            'adjusted_height_cm' => round($height, 2),
            'reference_version' => self::REFERENCE_VERSION,
        ];
    }

    private function interpolateReference(int $sex, float $ageMonths): array
    {
        $references = self::referenceData()[$sex] ?? null;

        if ($references === null) {
            throw new RuntimeException("WHO reference data is missing sex code {$sex}.");
        }

        $lowerMonth = (int) floor($ageMonths);
        $upperMonth = min(60, $lowerMonth + 1);
        $fraction = $ageMonths - $lowerMonth;
        $lower = $references[$lowerMonth] ?? null;
        $upper = $references[$upperMonth] ?? null;

        if ($lower === null || $upper === null) {
            throw new RuntimeException('WHO reference data is missing a required age interval.');
        }

        return [
            'l' => $lower['l'] + (($upper['l'] - $lower['l']) * $fraction),
            'm' => $lower['m'] + (($upper['m'] - $lower['m']) * $fraction),
            's' => $lower['s'] + (($upper['s'] - $lower['s']) * $fraction),
        ];
    }

    private static function referenceData(): array
    {
        if (self::$reference !== null) {
            return self::$reference;
        }

        $path = base_path('resources/data/who_lhfa_lms.csv');
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false || count($lines) < 123) {
            throw new RuntimeException('WHO length/height-for-age reference data could not be loaded.');
        }

        $reference = [];

        foreach (array_slice($lines, 1) as $line) {
            $values = str_getcsv($line);

            if (count($values) !== 5) {
                throw new RuntimeException('WHO reference data contains an invalid row.');
            }

            [$sex, $month, $l, $m, $s] = $values;
            $reference[(int) $sex][(int) $month] = [
                'l' => (float) $l,
                'm' => (float) $m,
                's' => (float) $s,
            ];
        }

        foreach ([1, 2] as $sex) {
            if (count($reference[$sex] ?? []) !== 61) {
                throw new RuntimeException("WHO reference data must contain age months 0 through 60 for sex {$sex}.");
            }
        }

        return self::$reference = $reference;
    }

    private function notAssessable(string $reason): array
    {
        return [
            'assessable' => false,
            'status' => 'not_assessable',
            'z_score' => null,
            'classification' => null,
            'label' => 'Belum dapat dihitung',
            'reason' => $reason,
            'age_days' => null,
            'age_months' => null,
            'adjusted_height_cm' => null,
            'reference_version' => self::REFERENCE_VERSION,
        ];
    }
}
