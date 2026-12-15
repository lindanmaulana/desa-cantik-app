<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Statistics\TerritoryFeatureService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('renders the algorithm dashboard for an authorized operator with empty data', function () {
    $user = User::query()->create([
        'fullname' => 'Operator Uji',
        'username' => 'operator-algorithm-test',
        'password' => 'test-password',
        'role' => UserRole::OPERATOR,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard.statistics.algorithms'))
        ->assertOk()
        ->assertSee('Ringkasan Data Wilayah')
        ->assertSee('Gambaran wilayah dan perkiraan pertumbuhan anak')
        ->assertSee('Pengelompokan Wilayah')
        ->assertDontSee('silhouette')
        ->assertDontSee('farthest-first')
        ->assertSee('Belum ada data wilayah.');
});

it('builds complete cross-pillar indicators without replacing manual growth status', function () {
    $now = now();

    foreach (range(1, 3) as $index) {
        $territoryId = (string) Str::uuid();
        $familyId = (string) Str::uuid();
        $adultId = (string) Str::uuid();
        $childId = (string) Str::uuid();

        DB::table('territories')->insert([
            'id' => $territoryId,
            'sub_village' => "Dusun {$index}",
            'rw' => sprintf('%03d', $index),
            'rt' => '001',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('families')->insert([
            'id' => $familyId,
            'territory_id' => $territoryId,
            'family_card_number' => sprintf('%016d', $index),
            'address_detail' => 'Alamat uji',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            [$adultId, sprintf('%016d', 100 + $index), "Warga Dewasa {$index}", 'head_of_family', now()->subYears(40)->toDateString()],
            [$childId, sprintf('%016d', 200 + $index), "Anak Uji {$index}", 'child', now()->subYear()->toDateString()],
        ] as [$citizenId, $idNumber, $name, $familyRole, $birthDate]) {
            DB::table('citizens')->insert([
                'id' => $citizenId,
                'family_id' => $familyId,
                'id_number' => $idNumber,
                'full_name' => $name,
                'family_role' => $familyRole,
                'gender' => 'male',
                'birth_place' => 'Kota Uji',
                'birth_date' => $birthDate,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('education_profiles')->insert([
            'id' => (string) Str::uuid(),
            'citizen_id' => $adultId,
            'education_level' => ['none', 'high_school', 'middle_school'][$index - 1],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('employment_profiles')->insert([
            'id' => (string) Str::uuid(),
            'citizen_id' => $adultId,
            'occupation' => 'Pekerja',
            'economic_status' => 'poor',
            'is_welfare_recipient' => $index === 2,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('housing_profiles')->insert([
            'id' => (string) Str::uuid(),
            'family_id' => $familyId,
            'house_condition' => $index === 2 ? 'unfit' : 'proper',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('child_growth_logs')->insert([
            'id' => (string) Str::uuid(),
            'citizen_id' => $childId,
            'measured_at' => now()->toDateString(),
            'weight' => 10,
            'height' => 75.7,
            'measurement_method' => 'recumber',
            'stunting_status' => 'severely_stunted',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $analysis = app(TerritoryFeatureService::class)->analyze();

    expect($analysis['clustering']['available'])->toBeTrue()
        ->and($analysis['clustering']['territory_count'])->toBe(3)
        ->and($analysis['feature_coverage']['who_stunting_share']['available_territories'])->toBe(3)
        ->and(array_sum(array_column($analysis['health_rows'], 'assessed')))->toBe(3)
        ->and(array_sum(array_column($analysis['health_rows'], 'not_stunted')))->toBe(3)
        ->and(DB::table('child_growth_logs')->where('stunting_status', 'severely_stunted')->count())->toBe(3);
});
