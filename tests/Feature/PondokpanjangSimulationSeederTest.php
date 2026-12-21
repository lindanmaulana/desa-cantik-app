<?php

use App\Models\ChildGrowthLog;
use App\Services\Statistics\GrowthZScoreService;
use App\Services\Statistics\TerritoryFeatureService;
use Database\Seeders\PondokpanjangSimulationSeeder;
use Illuminate\Support\Facades\DB;

it('seeds a clearly marked Pondokpanjang simulation that exercises K-means and HAZ', function () {
    $this->seed(PondokpanjangSimulationSeeder::class);

    expect(DB::table('territories')->count())->toBe(48)
        ->and(DB::table('families')->count())->toBe(2105)
        ->and(DB::table('citizens')->count())->toBe(6740)
        ->and(DB::table('education_profiles')->count())->toBe(6740)
        ->and(DB::table('employment_profiles')->count())->toBe(6740)
        ->and(DB::table('health_profiles')->count())->toBe(6740)
        ->and(DB::table('housing_profiles')->count())->toBe(2105)
        ->and(DB::table('child_growth_logs')->count())->toBe(384)
        ->and(DB::table('msmes')->count())->toBe(168)
        ->and(DB::table('users')->count())->toBe(0);

    expect(DB::table('citizens')->where('full_name', 'like', 'Warga Simulasi%')->count())->toBe(6740)
        ->and(DB::table('child_growth_logs')->where('notes', 'like', 'SIMULASI:%')->count())->toBe(384);

    $measurementCounts = DB::table('child_growth_logs')
        ->join('citizens', 'citizens.id', '=', 'child_growth_logs.citizen_id')
        ->join('families', 'families.id', '=', 'citizens.family_id')
        ->join('territories', 'territories.id', '=', 'families.territory_id')
        ->selectRaw('territories.id, COUNT(child_growth_logs.id) AS measurement_count')
        ->groupBy('territories.id')
        ->pluck('measurement_count');

    expect($measurementCounts)->toHaveCount(48)
        ->and($measurementCounts->every(fn ($count) => (int) $count === 8))->toBeTrue();

    $log = ChildGrowthLog::query()->with('citizen')->firstOrFail();
    $assessment = app(GrowthZScoreService::class)->assess($log->citizen, $log);

    expect($assessment['status'])->toBe('valid');

    $analysis = app(TerritoryFeatureService::class)->analyze();

    expect($analysis['feature_coverage']['who_stunting_share']['available_territories'])->toBe(48)
        ->and($analysis['clustering']['available'])->toBeTrue();
});
