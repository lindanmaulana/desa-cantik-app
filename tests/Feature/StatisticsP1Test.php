<?php

use App\Enums\EconomicType;
use App\Enums\EducationLevel;
use App\Enums\FamilyRole;
use App\Enums\Gender;
use App\Enums\HouseOwnership;
use App\Enums\SchoolParticipation;
use App\Enums\SocialType;
use App\Exports\StatisticsExport;
use App\Services\Statistics\EconomicService;
use App\Services\Statistics\HealthService;
use App\Services\Statistics\SocialService;
use App\Services\Statistics\StatisticsExportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function createStatisticsTestTerritory(string $rw, string $rt): string
{
    $id = (string) Str::uuid();
    $now = now();

    DB::table('territories')->insert([
        'id' => $id,
        'sub_village' => "Dusun {$rw}",
        'rw' => $rw,
        'rt' => $rt,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return $id;
}

function createStatisticsTestFamily(string $territoryId): string
{
    $id = (string) Str::uuid();
    $now = now();

    DB::table('families')->insert([
        'id' => $id,
        'territory_id' => $territoryId,
        'family_card_number' => (string) random_int(1000000000000000, 9999999999999999),
        'address_detail' => 'Alamat uji',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return $id;
}

function createStatisticsTestCitizen(?string $familyId = null, string $gender = 'male', string $religion = 'islam'): string
{
    $id = (string) Str::uuid();
    $now = now();

    DB::table('citizens')->insert([
        'id' => $id,
        'family_id' => $familyId,
        'id_number' => (string) random_int(1000000000000000, 9999999999999999),
        'full_name' => 'Warga Uji',
        'family_role' => FamilyRole::HEAD_OF_FAMILY->value,
        'gender' => $gender,
        'birth_place' => 'Kota Uji',
        'birth_date' => '1990-01-01',
        'religion' => $religion,
        'marital_status' => 'single',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return $id;
}

function createStatisticsTestEducationProfile(
    string $citizenId,
    EducationLevel $level,
    SchoolParticipation $participation,
): void {
    $now = now();

    DB::table('education_profiles')->insert([
        'id' => (string) Str::uuid(),
        'citizen_id' => $citizenId,
        'education_level' => $level->value,
        'highest_diploma' => EducationLevel::NONE->value,
        'school_participation' => $participation->value,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
}

it('keeps education and school participation counts aligned with their labels', function () {
    $none = createStatisticsTestCitizen();
    createStatisticsTestEducationProfile(
        $none,
        EducationLevel::NONE,
        SchoolParticipation::NOT_YET_IN_SCHOOL,
    );

    $elementary = createStatisticsTestCitizen();
    createStatisticsTestEducationProfile(
        $elementary,
        EducationLevel::ELEMENTORY_SCHOOL,
        SchoolParticipation::NOT_ATTENDING_ANYMORE,
    );

    $postgraduate = createStatisticsTestCitizen();
    createStatisticsTestEducationProfile(
        $postgraduate,
        EducationLevel::POSTGRADUATE,
        SchoolParticipation::CURRENTLY_IN_SCHOOL,
    );

    createStatisticsTestCitizen();

    $service = new SocialService;
    $education = $service->getEducationLevel();
    $participation = $service->getSchoolParticipation();
    $educationReport = app(StatisticsExportService::class)->module(
        'social',
        SocialType::EDUCATION_LEVEL->value,
    );

    expect($education['labels'])->toBe(SocialType::EDUCATION_LEVEL->labels())
        ->and(count($education['labels']))->toBe(count($education['datasets']))
        ->and($education['datasets'])->toBe([1, 1, 0, 0, 0, 0, 1, 1])
        ->and(array_column($educationReport['rows'], 'category'))->toBe($education['labels'])
        ->and($participation['labels'])->toBe(SocialType::SCHOOL_PARTICIPATION->labels())
        ->and(count($participation['labels']))->toBe(count($participation['datasets']))
        ->and($participation['datasets'])->toBe([1, 1, 1, 1]);
});

it('omits the legacy other religion category while counting supported religion values correctly', function () {
    $territory = createStatisticsTestTerritory('01', '01');
    $family = createStatisticsTestFamily($territory);

    foreach (['islam', 'protestant', 'catholic', 'hindu', 'budha', 'confucian', 'other'] as $religion) {
        createStatisticsTestCitizen($family, 'male', $religion);
    }

    $service = new SocialService;
    $religionData = $service->getReligion();
    $stats = $service->getSocialStats();

    expect($religionData['labels'])->toBe(SocialType::RELIGION->labels())
        ->and($religionData['labels'])->not->toContain('Lainnya')
        ->and($religionData['datasets'])->toBe([1, 1, 1, 1, 1, 1])
        ->and($religionData['by_territory'][0]['datasets'])->toBe([1, 1, 1, 1, 1, 1])
        ->and((int) $stats->total_religions)->toBe(6);
});

it('applies RT filters to economic statistics and their exports', function () {
    $rw = '01';
    $firstFamily = createStatisticsTestFamily(createStatisticsTestTerritory($rw, '01'));
    $secondFamily = createStatisticsTestFamily(createStatisticsTestTerritory($rw, '02'));

    $firstCitizen = createStatisticsTestCitizen($firstFamily);
    $secondCitizen = createStatisticsTestCitizen($secondFamily);
    $now = now();

    foreach ([[$firstCitizen, 'Guru'], [$secondCitizen, 'Nelayan']] as [$citizenId, $occupation]) {
        DB::table('employment_profiles')->insert([
            'id' => (string) Str::uuid(),
            'citizen_id' => $citizenId,
            'occupation' => $occupation,
            'economic_status' => 'poor',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $reports = app(StatisticsExportService::class)->module(
        'economic',
        EconomicType::OCCUPATION->value,
        $rw,
        '02',
    );

    expect($reports['rows'])->toHaveCount(1)
        ->and($reports['rows'][0]['category'])->toBe('Nelayan')
        ->and($reports['rows'][0]['total'])->toBe(1);
});

it('counts residents by gender for household attributes while the owned-house card counts families', function () {
    $family = createStatisticsTestFamily(createStatisticsTestTerritory('01', '01'));
    createStatisticsTestCitizen($family, Gender::MALE->value);
    createStatisticsTestCitizen($family, Gender::FEMALE->value);

    DB::table('housing_profiles')->insert([
        'id' => (string) Str::uuid(),
        'family_id' => $family,
        'house_ownership' => HouseOwnership::OWNED->value,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $service = new EconomicService;
    $data = $service->getHouseOwnership();
    $ownedIndex = array_search(
        HouseOwnership::OWNED->value,
        array_keys(EconomicType::HOUSE_OWNERSHIP->options()),
        true,
    );

    expect($data['male'][$ownedIndex])->toBe(1)
        ->and($data['female'][$ownedIndex])->toBe(1)
        ->and((int) $service->getEconomicStats()->total_self_owned_houses)->toBe(1);
});

it('does not present unavailable nutrition classification as zero or normal', function () {
    $serviceData = (new HealthService)->getNutritionalStatus();
    $report = app(StatisticsExportService::class)->module(
        'health',
        'nutritional_status',
    );

    expect($serviceData['available'])->toBeFalse()
        ->and($serviceData['datasets'])->toBeEmpty()
        ->and($report['rows'])->toBeEmpty()
        ->and($report['total'])->toBeNull()
        ->and((new StatisticsExport($report))->array())->toBe([[$serviceData['message']]]);
});
