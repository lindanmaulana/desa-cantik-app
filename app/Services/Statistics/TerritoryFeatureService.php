<?php

namespace App\Services\Statistics;

use App\Enums\HouseCondition;
use App\Models\Territory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TerritoryFeatureService
{
    private array $featureLabels = [
        'dependency_ratio' => 'Anak dan lansia dibanding warga usia kerja',
        'lower_education_share' => 'Warga dengan pendidikan SMP ke bawah',
        'welfare_recipient_share' => 'Warga penerima bantuan sosial',
        'unfit_housing_share' => 'Rumah dengan kondisi tidak layak',
        'msmes_per_1000_residents' => 'UMKM per 1.000 penduduk',
        'who_stunting_share' => 'Anak dengan tinggi di bawah acuan umur',
    ];

    public function __construct(
        private ChildGrowthAssessmentService $childGrowthAssessmentService,
        private TerritoryKMeansService $territoryKMeansService,
    ) {}

    public function analyze(): array
    {
        $territories = Territory::query()
            ->select(['id', 'rw', 'rt', 'sub_village'])
            ->orderBy('rw')
            ->orderBy('rt')
            ->get();

        $rows = $territories->map(fn (Territory $territory) => [
            'id' => $territory->id,
            'label' => $territory->rw || $territory->rt
                ? "RW {$territory->rw} / RT {$territory->rt}"
                : ($territory->sub_village ?: 'Wilayah tanpa label'),
            'features' => array_fill_keys(array_keys($this->featureLabels), null),
        ])->keyBy('id');

        $population = $this->populationByTerritory();
        $education = $this->educationByTerritory();
        $employment = $this->employmentByTerritory();
        $housing = $this->housingByTerritory();
        $msmes = $this->msmesByTerritory();
        $growth = $this->childGrowthAssessmentService->latestByTerritory();

        foreach ($rows as $id => $row) {
            $populationStats = $population[$id] ?? null;

            if ($populationStats && $populationStats['working_age'] > 0) {
                $row['features']['dependency_ratio'] =
                    ($populationStats['children'] + $populationStats['seniors']) / $populationStats['working_age'];
            }

            $educationStats = $education[$id] ?? null;

            if ($educationStats && $educationStats['total'] > 0) {
                $row['features']['lower_education_share'] =
                    $educationStats['lower'] / $educationStats['total'];
            }

            $employmentStats = $employment[$id] ?? null;

            if ($employmentStats && $employmentStats['total'] > 0) {
                $row['features']['welfare_recipient_share'] =
                    $employmentStats['recipients'] / $employmentStats['total'];
            }

            $housingStats = $housing[$id] ?? null;

            if ($housingStats && $housingStats['total'] > 0) {
                $row['features']['unfit_housing_share'] =
                    $housingStats['unfit'] / $housingStats['total'];
            }

            $msmeCount = $msmes[$id] ?? 0;

            if ($populationStats && $populationStats['residents'] > 0) {
                $row['features']['msmes_per_1000_residents'] =
                    ($msmeCount / $populationStats['residents']) * 1000;
            }

            $growthStats = $growth[$id] ?? null;

            if ($growthStats && $growthStats['assessed'] > 0) {
                $row['features']['who_stunting_share'] =
                    ($growthStats['severely_stunted'] + $growthStats['stunted']) / $growthStats['assessed'];
            }

            $rows[$id] = $row;
        }

        $territoryRows = $rows->values()->all();
        $coverage = [];

        foreach ($this->featureLabels as $key => $label) {
            $coverage[$key] = [
                'label' => $label,
                'available_territories' => collect($territoryRows)
                    ->filter(fn ($row) => $row['features'][$key] !== null)
                    ->count(),
                'total_territories' => count($territoryRows),
            ];
        }

        foreach ($territoryRows as &$row) {
            $row['cluster'] = null;
        }
        unset($row);

        $clustering = $this->territoryKMeansService->cluster($territoryRows, $this->featureLabels);

        if ($clustering['available']) {
            foreach ($territoryRows as &$row) {
                $row['cluster'] = $clustering['assignments'][$row['id']] ?? null;
                $row['cluster_label'] = $clustering['cluster_labels'][$row['cluster']] ?? null;
            }
            unset($row);
        }

        $clusterProfiles = [];

        foreach ($clustering['cluster_labels'] as $cluster => $label) {
            $members = collect($territoryRows)
                ->filter(fn ($row) => $row['cluster'] === $cluster)
                ->pluck('label')
                ->all();

            $clusterProfiles[] = [
                'label' => $label,
                'territories' => $members,
            ];
        }

        $healthRows = [];

        foreach ($territoryRows as $row) {
            $summary = $growth[$row['id']] ?? [
                'assessed' => 0,
                'not_assessable' => 0,
                'implausible' => 0,
                'severely_stunted' => 0,
                'stunted' => 0,
                'not_stunted' => 0,
                'tall' => 0,
            ];

            $healthRows[] = [
                'label' => $row['label'],
                ...$summary,
            ];
        }

        return [
            'territories' => $territoryRows,
            'health_rows' => $healthRows,
            'feature_labels' => $this->featureLabels,
            'feature_coverage' => $coverage,
            'clustering' => $clustering,
            'cluster_profiles' => $clusterProfiles,
            'infrastructure_note' => 'Data fasilitas belum bisa dibandingkan per wilayah karena belum terhubung dengan data RT/RW.',
        ];
    }

    private function populationByTerritory(): array
    {
        $today = CarbonImmutable::today();
        $todayDate = $today->toDateString();
        $age15Date = $today->subYears(15)->toDateString();
        $age65Date = $today->subYears(65)->toDateString();

        return DB::table('citizens')
            ->join('families', 'citizens.family_id', '=', 'families.id')
            ->whereNull('citizens.deleted_at')
            ->whereNull('families.deleted_at')
            ->selectRaw('families.territory_id, COUNT(citizens.id) AS residents')
            ->selectRaw(
                'SUM(CASE WHEN citizens.birth_date IS NOT NULL AND citizens.birth_date <= ? AND citizens.birth_date > ? THEN 1 ELSE 0 END) AS children',
                [$todayDate, $age15Date],
            )
            ->selectRaw(
                'SUM(CASE WHEN citizens.birth_date IS NOT NULL AND citizens.birth_date <= ? AND citizens.birth_date <= ? AND citizens.birth_date > ? THEN 1 ELSE 0 END) AS working_age',
                [$todayDate, $age15Date, $age65Date],
            )
            ->selectRaw(
                'SUM(CASE WHEN citizens.birth_date IS NOT NULL AND citizens.birth_date <= ? AND citizens.birth_date <= ? THEN 1 ELSE 0 END) AS seniors',
                [$todayDate, $age65Date],
            )
            ->groupBy('families.territory_id')
            ->get()
            ->keyBy('territory_id')
            ->map(fn ($row) => [
                'residents' => (int) $row->residents,
                'children' => (int) $row->children,
                'working_age' => (int) $row->working_age,
                'seniors' => (int) $row->seniors,
            ])
            ->all();
    }

    private function educationByTerritory(): array
    {
        return DB::table('education_profiles')
            ->join('citizens', 'education_profiles.citizen_id', '=', 'citizens.id')
            ->join('families', 'citizens.family_id', '=', 'families.id')
            ->whereNull('citizens.deleted_at')
            ->whereNull('families.deleted_at')
            ->selectRaw('families.territory_id, COUNT(*) AS total')
            ->selectRaw(
                "SUM(CASE WHEN education_profiles.education_level IN ('none', 'elementory_school', 'middle_school') THEN 1 ELSE 0 END) AS lower",
            )
            ->groupBy('families.territory_id')
            ->get()
            ->keyBy('territory_id')
            ->map(fn ($row) => ['total' => (int) $row->total, 'lower' => (int) $row->lower])
            ->all();
    }

    private function employmentByTerritory(): array
    {
        return DB::table('employment_profiles')
            ->join('citizens', 'employment_profiles.citizen_id', '=', 'citizens.id')
            ->join('families', 'citizens.family_id', '=', 'families.id')
            ->whereNull('citizens.deleted_at')
            ->whereNull('families.deleted_at')
            ->selectRaw('families.territory_id, COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN employment_profiles.is_welfare_recipient = 1 THEN 1 ELSE 0 END) AS recipients')
            ->groupBy('families.territory_id')
            ->get()
            ->keyBy('territory_id')
            ->map(fn ($row) => ['total' => (int) $row->total, 'recipients' => (int) $row->recipients])
            ->all();
    }

    private function housingByTerritory(): array
    {
        return DB::table('housing_profiles')
            ->join('families', 'housing_profiles.family_id', '=', 'families.id')
            ->whereNull('families.deleted_at')
            ->selectRaw('families.territory_id, COUNT(*) AS total')
            ->selectRaw(
                'SUM(CASE WHEN housing_profiles.house_condition = ? THEN 1 ELSE 0 END) AS unfit',
                [HouseCondition::UNFIT->value],
            )
            ->groupBy('families.territory_id')
            ->get()
            ->keyBy('territory_id')
            ->map(fn ($row) => ['total' => (int) $row->total, 'unfit' => (int) $row->unfit])
            ->all();
    }

    private function msmesByTerritory(): array
    {
        return DB::table('msmes')
            ->join('citizens', 'msmes.citizen_id', '=', 'citizens.id')
            ->join('families', 'citizens.family_id', '=', 'families.id')
            ->whereNull('msmes.deleted_at')
            ->whereNull('citizens.deleted_at')
            ->whereNull('families.deleted_at')
            ->selectRaw('families.territory_id, COUNT(msmes.id) AS total')
            ->groupBy('families.territory_id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->territory_id => (int) $row->total])
            ->all();
    }
}
