<?php

use App\Enums\MeasurementMethod;
use App\Models\ChildGrowthLog;
use App\Models\Citizen;
use App\Services\Statistics\GrowthZScoreService;
use Carbon\CarbonImmutable;

function createGrowthAssessment(string $measuredAt, float $height, string $method = 'recumber'): ChildGrowthLog
{
    $log = new ChildGrowthLog;
    $log->measured_at = $measuredAt;
    $log->height = $height;
    $log->measurement_method = $method;

    return $log;
}

it('returns zero for the published male median at birth', function () {
    $birthDate = CarbonImmutable::today()->toDateString();
    $citizen = new Citizen(['birth_date' => $birthDate, 'gender' => 'male']);
    $log = createGrowthAssessment($birthDate, 49.8842);

    $result = app(GrowthZScoreService::class)->assess($citizen, $log);

    expect($result['status'])->toBe('valid')
        ->and($result['z_score'])->toBe(0.0)
        ->and($result['classification'])->toBe('not_stunted');

    $female = new Citizen(['birth_date' => $birthDate, 'gender' => 'female']);
    $femaleResult = app(GrowthZScoreService::class)->assess(
        $female,
        createGrowthAssessment($birthDate, 49.1477),
    );

    expect($femaleResult['status'])->toBe('valid')
        ->and($femaleResult['z_score'])->toBe(0.0);
});

it('adjusts standing measurements below 24 months and keeps manual status separate', function () {
    $birthDate = CarbonImmutable::today()->subYear()->toDateString();
    $citizen = new Citizen(['birth_date' => $birthDate, 'gender' => 'female']);
    $log = createGrowthAssessment(
        CarbonImmutable::today()->toDateString(),
        70.0,
        MeasurementMethod::STANDING->value,
    );
    $log->stunting_status = null;

    $result = app(GrowthZScoreService::class)->assess($citizen, $log);

    expect($result['status'])->toBe('valid')
        ->and($result['adjusted_height_cm'])->toBe(70.7)
        ->and($log->stunting_status)->toBeNull();
});

it('rejects unsupported age and measurement combinations', function () {
    $today = CarbonImmutable::today();
    $citizen = new Citizen([
        'birth_date' => $today->subMonths(4)->toDateString(),
        'gender' => 'male',
    ]);

    $tooYoungStanding = app(GrowthZScoreService::class)->assess(
        $citizen,
        createGrowthAssessment($today->toDateString(), 60.0, MeasurementMethod::STANDING->value),
    );
    $olderThanStandard = app(GrowthZScoreService::class)->assess(
        new Citizen(['birth_date' => $today->subYears(6)->toDateString(), 'gender' => 'male']),
        createGrowthAssessment($today->toDateString(), 110.0),
    );

    expect($tooYoungStanding['status'])->toBe('not_assessable')
        ->and($olderThanStandard['status'])->toBe('not_assessable');
});

it('converts recumbent measurements to standing height from 24 months onward', function () {
    $today = CarbonImmutable::today();
    $citizen = new Citizen([
        'birth_date' => $today->subDays(800)->toDateString(),
        'gender' => 'male',
    ]);

    $result = app(GrowthZScoreService::class)->assess(
        $citizen,
        createGrowthAssessment($today->toDateString(), 90.0),
    );

    expect($result['adjusted_height_cm'])->toBe(89.3);
});

it('flags measurements outside the WHO plausibility range', function () {
    $birthDate = CarbonImmutable::today()->toDateString();
    $citizen = new Citizen(['birth_date' => $birthDate, 'gender' => 'female']);

    $result = app(GrowthZScoreService::class)->assess(
        $citizen,
        createGrowthAssessment($birthDate, 200.0),
    );

    expect($result['status'])->toBe('implausible')
        ->and($result['assessable'])->toBeFalse()
        ->and($result['z_score'])->toBeGreaterThan(6);
});

it('distinguishes measurements above three standard deviations from the normal range', function () {
    $birthDate = CarbonImmutable::today()->toDateString();
    $citizen = new Citizen(['birth_date' => $birthDate, 'gender' => 'male']);

    $result = app(GrowthZScoreService::class)->assess(
        $citizen,
        createGrowthAssessment($birthDate, 56.0),
    );

    expect($result['status'])->toBe('valid')
        ->and($result['z_score'])->toBeGreaterThan(3)
        ->and($result['classification'])->toBe('tall')
        ->and($result['label'])->toContain('Tinggi di atas acuan umur');
});
