<?php

namespace Database\Seeders;

use App\Enums\BpjsStatus;
use App\Enums\BumdesPartnershipStatus;
use App\Enums\BusinessCategory;
use App\Enums\CapitalSource;
use App\Enums\ConditionInfrastructure;
use App\Enums\CookingFuel;
use App\Enums\DigitalPlatformType;
use App\Enums\DisabilityType;
use App\Enums\EconomicStatus;
use App\Enums\EducationLevel;
use App\Enums\ElectricityCapacity;
use App\Enums\ElectricitySource;
use App\Enums\EmploymentStatus;
use App\Enums\FacilityType;
use App\Enums\FamilyRole;
use App\Enums\FloorMaterial;
use App\Enums\Gender;
use App\Enums\HouseCondition;
use App\Enums\HouseOwnership;
use App\Enums\JobSector;
use App\Enums\KbMethod;
use App\Enums\LegalEntityType;
use App\Enums\MaritalStatus;
use App\Enums\MeasurementMethod;
use App\Enums\Religion;
use App\Enums\RoofMaterial;
use App\Enums\SanitationType;
use App\Enums\SchoolParticipation;
use App\Enums\StuntingStatus;
use App\Enums\WallMaterial;
use App\Enums\WaterSource;
use App\Models\VillageSetting;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PondokpanjangSimulationSeeder extends Seeder
{
    private const CITIZEN_COUNT = 6740;

    private const FAMILY_COUNT = 2105;

    private const TERRITORY_COUNT = 48;

    private const RW_COUNT = 21;

    private const CHILDREN_UNDER_18 = 1462;

    private const WORKING_AGE_RESIDENTS = 4531;

    private const SENIOR_RESIDENTS = 747;

    private const MEASURED_TODDLERS = 384;

    private const MALE_RESIDENTS = 3490;

    private const INSERT_CHUNK_SIZE = 75;

    public function run(): void
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            throw new RuntimeException('Simulasi Pondokpanjang hanya boleh dibuat di local atau testing.');
        }

        if (DB::table('users')->whereNotNull('territory_id')->exists()) {
            throw new RuntimeException('Seeder dibatalkan karena ada akun yang masih terikat ke wilayah lama.');
        }

        mt_srand(20261220);

        DB::transaction(function (): void {
            $this->clearExistingDemoData();
            $this->updateVillageSetting();

            $now = CarbonImmutable::now();
            $territories = $this->createTerritories($now);
            [$families, $extraSlotsByTerritory] = $this->createFamilies($territories, $now);
            $population = $this->createPopulation($now);
            $lmsReference = $this->loadLmsReference();

            $rows = [
                'citizens' => [],
                'education_profiles' => [],
                'employment_profiles' => [],
                'health_profiles' => [],
                'child_growth_logs' => [],
                'adult_ids_by_territory' => array_fill(0, self::TERRITORY_COUNT, []),
            ];

            $personNumber = 0;
            $adultNumber = 0;

            foreach ($families as $family) {
                $this->appendPerson(
                    $population['adults'][$adultNumber++],
                    $family,
                    FamilyRole::HEAD_OF_FAMILY,
                    $rows,
                    $personNumber,
                    $now,
                    $lmsReference,
                );
                $this->appendPerson(
                    $population['adults'][$adultNumber++],
                    $family,
                    FamilyRole::SPOUSE,
                    $rows,
                    $personNumber,
                    $now,
                    $lmsReference,
                );
            }

            $extraPeople = [
                ...$population['toddlers'],
                ...$population['older_children'],
                ...array_slice($population['adults'], $adultNumber),
            ];
            $extraSlots = $this->roundRobinExtraSlots($extraSlotsByTerritory);

            foreach ($extraPeople as $index => $person) {
                $slot = $extraSlots[$index];
                $role = $person['age_years'] < 18
                    ? FamilyRole::CHILD
                    : ($person['age_years'] >= 60 ? FamilyRole::PARENT : FamilyRole::OTHER_RELATIVE);

                $this->appendPerson(
                    $person,
                    $slot,
                    $role,
                    $rows,
                    $personNumber,
                    $now,
                    $lmsReference,
                );
            }

            $this->insertRows('citizens', $rows['citizens']);
            $this->insertRows('education_profiles', $rows['education_profiles']);
            $this->insertRows('employment_profiles', $rows['employment_profiles']);
            $this->insertRows('health_profiles', $rows['health_profiles']);
            $this->insertRows('child_growth_logs', $rows['child_growth_logs']);

            $this->createHousingProfiles($families, $now);
            $this->createMsmes($rows['adult_ids_by_territory'], $now);
            $this->createInfrastructure($now);
        });
    }

    private function clearExistingDemoData(): void
    {
        foreach ([
            'child_growth_logs',
            'housing_profiles',
            'health_profiles',
            'employment_profiles',
            'education_profiles',
            'msmes',
            'infrastructures',
            'spatial_data',
            'citizens',
            'families',
            'territories',
        ] as $table) {
            DB::table($table)->delete();
        }
    }

    private function updateVillageSetting(): void
    {
        $setting = VillageSetting::query()->first();

        VillageSetting::updateOrCreate(
            ['id' => $setting?->id ?? (string) Str::uuid()],
            [
                'village_name' => 'Desa Pondokpanjang',
                'village_code' => 'SIMULASI-PONDOK',
                'subdistrict_name' => 'Kecamatan Cihara',
                'regency_name' => 'Kabupaten Lebak',
                'province_name' => 'Provinsi Banten',
                'village_head_name' => null,
                'village_head_nip' => null,
                'app_title' => 'Desa Cantik Pondokpanjang - SIMULASI',
                'office_address' => null,
                'postal_code' => null,
                'official_email' => null,
                'phone_number' => null,
                'latitude' => null,
                'longitude' => null,
                'facebook_url' => null,
                'youtube_url' => null,
                'instagram_url' => null,
            ],
        );
    }

    private function createTerritories(CarbonImmutable $now): array
    {
        $territories = [];

        for ($index = 0; $index < self::TERRITORY_COUNT; $index++) {
            $rwNumber = (int) floor($index * self::RW_COUNT / self::TERRITORY_COUNT) + 1;
            $rt = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
            $rw = str_pad((string) $rwNumber, 3, '0', STR_PAD_LEFT);

            $territories[] = [
                'id' => (string) Str::uuid(),
                'sub_village' => "Wilayah Simulasi RW {$rw}",
                'area_name' => "RT {$rt}",
                'rw' => $rw,
                'rt' => $rt,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->insertRows('territories', $territories);

        return $territories;
    }

    private function createFamilies(array $territories, CarbonImmutable $now): array
    {
        $firstTerritorySizes = [
            ...array_fill(0, 113, 3),
            ...array_fill(0, 37, 4),
        ];
        $otherTerritorySizes = [
            ...array_fill(0, 499, 2),
            ...array_fill(0, 787, 3),
            ...array_fill(0, 463, 4),
            ...array_fill(0, 195, 5),
            ...array_fill(0, 10, 6),
            7,
        ];
        shuffle($otherTerritorySizes);

        $families = [];
        $familyRows = [];
        $extraSlotsByTerritory = array_fill(0, self::TERRITORY_COUNT, []);
        $familyNumber = 0;
        $otherSizeOffset = 0;

        for ($territoryIndex = 0; $territoryIndex < self::TERRITORY_COUNT; $territoryIndex++) {
            $familyCount = $territoryIndex === 0
                ? 150
                : ($territoryIndex <= 28 ? 42 : 41);
            $sizes = $territoryIndex === 0
                ? $firstTerritorySizes
                : array_slice($otherTerritorySizes, $otherSizeOffset, $familyCount);

            if ($territoryIndex > 0) {
                $otherSizeOffset += $familyCount;
            }

            foreach ($sizes as $size) {
                $familyNumber++;
                $familyId = (string) Str::uuid();
                $territory = $territories[$territoryIndex];

                $familyRows[] = [
                    'id' => $familyId,
                    'territory_id' => $territory['id'],
                    'family_card_number' => '8888888888'.str_pad((string) $familyNumber, 6, '0', STR_PAD_LEFT),
                    'address_detail' => "Alamat simulasi RT {$territory['rt']} / RW {$territory['rw']}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $families[] = [
                    'id' => $familyId,
                    'territory_id' => $territory['id'],
                    'territory_index' => $territoryIndex,
                    'size' => $size,
                    'rt' => $territory['rt'],
                    'rw' => $territory['rw'],
                ];

                for ($slot = 2; $slot < $size; $slot++) {
                    $extraSlotsByTerritory[$territoryIndex][] = $families[array_key_last($families)];
                }
            }
        }

        if ($familyNumber !== self::FAMILY_COUNT || $otherSizeOffset !== count($otherTerritorySizes)) {
            throw new RuntimeException('Jumlah keluarga simulasi tidak sesuai dengan target.');
        }

        $this->insertRows('families', $familyRows);

        return [$families, $extraSlotsByTerritory];
    }

    private function createPopulation(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $people = [];

        for ($index = 0; $index < self::MEASURED_TODDLERS; $index++) {
            $ageMonths = mt_rand(1, 59);
            $birthDate = $today->subDays((int) round($ageMonths * 30.4375));
            $people[] = $this->person($birthDate, true);
        }

        for ($index = 0; $index < self::CHILDREN_UNDER_18 - self::MEASURED_TODDLERS; $index++) {
            $age = mt_rand(6, 17);
            $birthDate = $today->subYears($age)->subDays(mt_rand(0, 364));
            $people[] = $this->person($birthDate, false);
        }

        for ($index = 0; $index < self::WORKING_AGE_RESIDENTS; $index++) {
            $age = mt_rand(18, 59);
            $birthDate = $today->subYears($age)->subDays(mt_rand(0, 364));
            $people[] = $this->person($birthDate, false);
        }

        for ($index = 0; $index < self::SENIOR_RESIDENTS; $index++) {
            $age = mt_rand(60, 90);
            $birthDate = $today->subYears($age)->subDays(mt_rand(0, 364));
            $people[] = $this->person($birthDate, false);
        }

        if (count($people) !== self::CITIZEN_COUNT) {
            throw new RuntimeException('Jumlah warga simulasi tidak sesuai dengan target.');
        }

        $genders = [
            ...array_fill(0, self::MALE_RESIDENTS, Gender::MALE->value),
            ...array_fill(0, self::CITIZEN_COUNT - self::MALE_RESIDENTS, Gender::FEMALE->value),
        ];
        shuffle($genders);

        foreach ($people as $index => &$person) {
            $person['gender'] = $genders[$index];
        }
        unset($person);

        $adultOccupations = [
            ...array_fill(0, 214, 'student'),
            ...array_fill(0, 1211, 'not_working'),
            ...array_fill(0, 1754, 'household'),
            ...array_fill(0, 1239, 'self_employed'),
            ...array_fill(0, 443, 'farmer'),
            ...array_fill(0, 155, 'casual_worker'),
            ...array_fill(0, 262, 'private_employee'),
        ];
        shuffle($adultOccupations);

        $toddlers = array_slice($people, 0, self::MEASURED_TODDLERS);
        $olderChildren = array_slice(
            $people,
            self::MEASURED_TODDLERS,
            self::CHILDREN_UNDER_18 - self::MEASURED_TODDLERS,
        );
        $adults = array_slice($people, self::CHILDREN_UNDER_18);

        foreach ($toddlers as &$person) {
            $person['occupation_type'] = 'not_working';
        }
        unset($person);

        foreach ($olderChildren as &$person) {
            $person['occupation_type'] = 'student';
        }
        unset($person);

        foreach ($adults as $index => &$person) {
            $person['occupation_type'] = $adultOccupations[$index];
        }
        unset($person);
        shuffle($adults);

        return [
            'toddlers' => $toddlers,
            'older_children' => $olderChildren,
            'adults' => $adults,
        ];
    }

    private function person(CarbonImmutable $birthDate, bool $isToddler): array
    {
        return [
            'id' => (string) Str::uuid(),
            'birth_date' => $birthDate,
            'age_years' => $birthDate->age,
            'gender' => null,
            'is_toddler' => $isToddler,
            'occupation_type' => null,
        ];
    }

    private function roundRobinExtraSlots(array $slotsByTerritory): array
    {
        $slots = [];
        $maxSlots = max(array_map('count', $slotsByTerritory));

        for ($slotIndex = 0; $slotIndex < $maxSlots; $slotIndex++) {
            foreach ($slotsByTerritory as $territorySlots) {
                if (isset($territorySlots[$slotIndex])) {
                    $slots[] = $territorySlots[$slotIndex];
                }
            }
        }

        return $slots;
    }

    private function appendPerson(
        array $person,
        array $family,
        FamilyRole $familyRole,
        array &$rows,
        int &$personNumber,
        CarbonImmutable $now,
        array $lmsReference,
    ): void {
        $personNumber++;
        $territoryIndex = $family['territory_index'];
        $citizenId = $person['id'];
        $educationLevel = $this->educationLevelFor($person['age_years'], $territoryIndex);
        $employment = $this->employmentFor($person, $territoryIndex);

        $rows['citizens'][] = [
            'id' => $citizenId,
            'family_id' => $family['id'],
            'id_number' => '9999999999'.str_pad((string) $personNumber, 6, '0', STR_PAD_LEFT),
            'full_name' => 'Warga Simulasi '.str_pad((string) $personNumber, 5, '0', STR_PAD_LEFT),
            'family_role' => $familyRole->value,
            'gender' => $person['gender'],
            'birth_place' => 'Data simulasi',
            'birth_date' => $person['birth_date']->toDateString(),
            'religion' => Religion::ISLAM->value,
            'marital_status' => in_array($familyRole, [FamilyRole::HEAD_OF_FAMILY, FamilyRole::SPOUSE], true)
                ? MaritalStatus::MARRIED->value
                : MaritalStatus::SINGLE->value,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $rows['education_profiles'][] = [
            'id' => (string) Str::uuid(),
            'citizen_id' => $citizenId,
            'education_level' => $educationLevel->value,
            'highest_diploma' => $educationLevel->value,
            'school_participation' => $person['age_years'] < 6
                ? SchoolParticipation::NOT_YET_IN_SCHOOL->value
                : ($person['age_years'] <= 18
                    ? SchoolParticipation::CURRENTLY_IN_SCHOOL->value
                    : SchoolParticipation::NOT_ATTENDING_ANYMORE->value),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $rows['employment_profiles'][] = [
            'id' => (string) Str::uuid(),
            'citizen_id' => $citizenId,
            ...$employment,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $rows['health_profiles'][] = [
            'id' => (string) Str::uuid(),
            'citizen_id' => $citizenId,
            'disability_type' => DisabilityType::NONE->value,
            'is_pregnant' => false,
            'kb_method' => KbMethod::NONE->value,
            'bpjs_status' => mt_rand(1, 100) <= 70
                ? BpjsStatus::GOVERMENT_SUBSIDIZED->value
                : BpjsStatus::NONE->value,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if ($person['age_years'] >= 18) {
            $rows['adult_ids_by_territory'][$territoryIndex][] = $citizenId;
        }

        if ($person['is_toddler']) {
            $rows['child_growth_logs'][] = $this->growthLog($person, $citizenId, $territoryIndex, $now, $lmsReference);
        }
    }

    private function educationLevelFor(int $age, int $territoryIndex): EducationLevel
    {
        if ($age < 6) {
            return EducationLevel::NONE;
        }

        if ($age < 12) {
            return EducationLevel::ELEMENTORY_SCHOOL;
        }

        if ($age < 16) {
            return mt_rand(1, 100) <= 75
                ? EducationLevel::MIDDLE_SCHOOL
                : EducationLevel::ELEMENTORY_SCHOOL;
        }

        if ($age < 18) {
            return mt_rand(1, 100) <= 65
                ? EducationLevel::HIGH_SCHOOL
                : EducationLevel::MIDDLE_SCHOOL;
        }

        $lowerEducationShare = [82, 74, 66, 58][$territoryIndex % 4];

        if (mt_rand(1, 100) <= $lowerEducationShare) {
            return match (mt_rand(1, 100)) {
                1 => EducationLevel::NONE,
                2, 3, 4 => EducationLevel::MIDDLE_SCHOOL,
                default => EducationLevel::ELEMENTORY_SCHOOL,
            };
        }

        return match (mt_rand(1, 100)) {
            1, 2, 3, 4, 5 => EducationLevel::ASSOCIATE_DEGREE,
            6, 7, 8, 9, 10, 11, 12, 13, 14, 15 => EducationLevel::BACHELOR_DEGREE,
            default => EducationLevel::HIGH_SCHOOL,
        };
    }

    private function employmentFor(array $person, int $territoryIndex): array
    {
        $occupation = match ($person['occupation_type']) {
            'student' => ['Pelajar/Mahasiswa', JobSector::OTHER, EmploymentStatus::UNPAID_WORKER, false],
            'not_working' => ['Belum/Tidak Bekerja', JobSector::OTHER, EmploymentStatus::UNPAID_WORKER, false],
            'household' => ['Mengurus Rumah Tangga', JobSector::OTHER, EmploymentStatus::UNPAID_WORKER, false],
            'self_employed' => ['Wiraswasta', JobSector::TRADE_SERVICE, EmploymentStatus::SELF_EMPLOYED, true],
            'farmer' => ['Petani/Pekebun', JobSector::AGRICULTURE, EmploymentStatus::SELF_EMPLOYED, true],
            'casual_worker' => ['Buruh Harian Lepas', JobSector::AGRICULTURE, EmploymentStatus::CASUAL_WORKER, true],
            'private_employee' => ['Karyawan Swasta', JobSector::MANUFACTURING, EmploymentStatus::EMPLOYEE, true],
        };

        [$label, $sector, $status, $isWorking] = $occupation;
        $welfareRate = [4, 9, 16, 23][$territoryIndex % 4];
        $isWelfareRecipient = $isWorking && mt_rand(1, 100) <= $welfareRate;

        return [
            'occupation' => $label,
            'job_sector' => $sector->value,
            'employment_status' => $status->value,
            'monthly_income' => $isWorking ? mt_rand(1200000, 6500000) : 0,
            'economic_status' => $isWelfareRecipient
                ? EconomicStatus::POOR->value
                : (mt_rand(1, 100) <= 8 ? EconomicStatus::HIGH_INCOME->value : EconomicStatus::MIDDLE_INCOME->value),
            'is_welfare_recipient' => $isWelfareRecipient,
            'assistance_type' => $isWelfareRecipient ? 'Bantuan simulasi' : null,
        ];
    }

    private function createHousingProfiles(array $families, CarbonImmutable $now): void
    {
        $profiles = [];
        $unfitRates = [8, 15, 25, 34];

        foreach ($families as $family) {
            $unfit = mt_rand(1, 100) <= $unfitRates[$family['territory_index'] % 4];

            $profiles[] = [
                'id' => (string) Str::uuid(),
                'family_id' => $family['id'],
                'house_ownership' => mt_rand(1, 100) <= 82
                    ? HouseOwnership::OWNED->value
                    : HouseOwnership::RENTED->value,
                'house_condition' => $unfit ? HouseCondition::UNFIT->value : HouseCondition::PROPER->value,
                'floor_material' => FloorMaterial::CERAMIC_TILE->value,
                'wall_material' => WallMaterial::MASONRY_BRICK->value,
                'roof_material' => RoofMaterial::CLAY_TILE->value,
                'water_source' => WaterSource::PROTECTED_WELL->value,
                'sanitation_type' => SanitationType::PRIVATE_FLUSH_TOILET->value,
                'cooking_fuel' => CookingFuel::LPG_GAS->value,
                'electricity_source' => ElectricitySource::PLN_METERED->value,
                'electricity_capacity' => ElectricityCapacity::VA_900->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->insertRows('housing_profiles', $profiles);
    }

    private function createMsmes(array $adultIdsByTerritory, CarbonImmutable $now): void
    {
        $categories = BusinessCategory::cases();
        $platforms = DigitalPlatformType::cases();
        $capitalSources = CapitalSource::cases();
        $partnerships = BumdesPartnershipStatus::cases();
        $businesses = [];
        $businessNumber = 0;

        foreach ($adultIdsByTerritory as $territoryIndex => $citizenIds) {
            $count = 2 + ($territoryIndex % 4);

            for ($index = 0; $index < $count; $index++) {
                $businessNumber++;
                $businesses[] = [
                    'id' => (string) Str::uuid(),
                    'citizen_id' => $citizenIds[$index % count($citizenIds)],
                    'business_name' => 'Usaha Simulasi '.str_pad((string) $businessNumber, 4, '0', STR_PAD_LEFT),
                    'business_category' => $categories[mt_rand(0, count($categories) - 1)]->value,
                    'license_number' => 'SIM-NIB-'.str_pad((string) $businessNumber, 6, '0', STR_PAD_LEFT),
                    'employee_count' => mt_rand(0, 8),
                    'monthly_revenue' => mt_rand(1000000, 20000000),
                    'legal_entity_type' => LegalEntityType::UNREGISTERED->value,
                    'uses_digital_payment' => mt_rand(0, 1) === 1,
                    'digital_platform_type' => $platforms[mt_rand(0, count($platforms) - 1)]->value,
                    'capital_source' => $capitalSources[mt_rand(0, count($capitalSources) - 1)]->value,
                    'is_environmentally_friendly' => mt_rand(0, 1) === 1,
                    'bumdes_partnership_status' => $partnerships[mt_rand(0, count($partnerships) - 1)]->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $this->insertRows('msmes', $businesses);
    }

    private function createInfrastructure(CarbonImmutable $now): void
    {
        $types = [
            FacilityType::GOVERMENT,
            FacilityType::HEALTH,
            FacilityType::EDUCATION,
            FacilityType::WORSHIP,
            FacilityType::ROAD,
            FacilityType::IRRIGATION,
            FacilityType::BRIDGE,
            FacilityType::HEALTH,
        ];
        $facilities = [];

        foreach ($types as $index => $type) {
            $number = $index + 1;
            $facilities[] = [
                'id' => (string) Str::uuid(),
                'facility_name' => 'Fasilitas Simulasi '.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'facility_type' => $type->value,
                'condition' => ConditionInfrastructure::GOOD->value,
                'construction_year' => 2020 + ($index % 7),
                'funding_source' => 'Sumber dana simulasi',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->insertRows('infrastructures', $facilities);
    }

    private function growthLog(
        array $person,
        string $citizenId,
        int $territoryIndex,
        CarbonImmutable $now,
        array $lmsReference,
    ): array {
        $measuredAt = $now->startOfDay();
        $ageDays = $person['birth_date']->diffInDays($measuredAt);
        $ageMonths = $ageDays / 30.4375;
        $sex = $person['gender'] === Gender::MALE->value ? 1 : 2;
        $zCenters = [-2.9, -0.5, 1.2];
        $targetZ = $zCenters[intdiv($territoryIndex, 16)] + (mt_rand(-60, 60) / 100);
        $lms = $this->interpolateLms($lmsReference, $sex, $ageMonths);
        $height = $this->heightForTargetZScore($lms, $targetZ);
        $method = $ageMonths < 24
            ? MeasurementMethod::RECUMBENT
            : MeasurementMethod::STANDING;
        $stuntingStatus = $targetZ < -3
            ? StuntingStatus::SEVERELY_STUNTED
            : ($targetZ < -2 ? StuntingStatus::STUNTED : StuntingStatus::NORMAL);

        return [
            'id' => (string) Str::uuid(),
            'citizen_id' => $citizenId,
            'measured_at' => $measuredAt->toDateString(),
            'weight' => round(3.2 + ($ageMonths * 0.21) + (mt_rand(-50, 50) / 100), 2),
            'height' => round($height, 2),
            'measurement_method' => $method->value,
            'vit_a_received' => mt_rand(0, 1) === 1,
            'stunting_status' => $stuntingStatus->value,
            'recorded_by' => null,
            'notes' => 'SIMULASI: tinggi, berat, dan tanggal ukur bukan hasil pengukuran Posyandu.',
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function loadLmsReference(): array
    {
        $path = base_path('resources/data/who_lhfa_lms.csv');
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false || count($lines) < 123) {
            throw new RuntimeException('Referensi LMS untuk data simulasi tidak dapat dimuat.');
        }

        $reference = [];

        foreach (array_slice($lines, 1) as $line) {
            $values = str_getcsv($line);

            if (count($values) !== 5) {
                throw new RuntimeException('Referensi LMS memiliki baris yang tidak valid.');
            }

            [$sex, $month, $l, $m, $s] = $values;
            $reference[(int) $sex][(int) $month] = [
                'l' => (float) $l,
                'm' => (float) $m,
                's' => (float) $s,
            ];
        }

        return $reference;
    }

    private function interpolateLms(array $reference, int $sex, float $ageMonths): array
    {
        $lowerMonth = (int) floor($ageMonths);
        $upperMonth = min(60, $lowerMonth + 1);
        $fraction = $ageMonths - $lowerMonth;
        $lower = $reference[$sex][$lowerMonth] ?? null;
        $upper = $reference[$sex][$upperMonth] ?? null;

        if ($lower === null || $upper === null) {
            throw new RuntimeException('Referensi LMS tidak memiliki rentang umur yang dibutuhkan.');
        }

        return [
            'l' => $lower['l'] + (($upper['l'] - $lower['l']) * $fraction),
            'm' => $lower['m'] + (($upper['m'] - $lower['m']) * $fraction),
            's' => $lower['s'] + (($upper['s'] - $lower['s']) * $fraction),
        ];
    }

    private function heightForTargetZScore(array $lms, float $zScore): float
    {
        if ($lms['l'] === 0.0) {
            return $lms['m'] * exp($lms['s'] * $zScore);
        }

        $base = 1 + ($lms['l'] * $lms['s'] * $zScore);

        if ($base <= 0) {
            throw new RuntimeException('Nilai simulasi HAZ tidak dapat dikonversi menjadi tinggi badan.');
        }

        return $lms['m'] * pow($base, 1 / $lms['l']);
    }

    private function insertRows(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::INSERT_CHUNK_SIZE) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
