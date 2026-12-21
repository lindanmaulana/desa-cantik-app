<?php

namespace App\Services\Statistics;

class TerritoryKMeansService
{
    public function cluster(array $territories, array $featureLabels): array
    {
        $excludedFeatures = [];
        $completeFeatures = [];

        foreach ($featureLabels as $key => $label) {
            $isComplete = count($territories) > 0;

            foreach ($territories as $territory) {
                $value = $territory['features'][$key] ?? null;

                if (!is_numeric($value) || !is_finite((float) $value)) {
                    $isComplete = false;
                    break;
                }
            }

            if ($isComplete) {
                $completeFeatures[$key] = $label;
            } else {
                $excludedFeatures[$key] = 'Belum dipakai: masih ada wilayah yang belum memiliki data.';
            }
        }

        if (count($territories) < 3 || $completeFeatures === []) {
            return $this->unavailable($territories, $completeFeatures, $excludedFeatures);
        }

        $means = [];
        $deviations = [];

        foreach ($completeFeatures as $key => $label) {
            $values = array_map(
                fn ($territory) => (float) $territory['features'][$key],
                $territories,
            );
            $mean = array_sum($values) / count($values);
            $variance = array_sum(array_map(fn ($value) => ($value - $mean) ** 2, $values)) / count($values);
            $deviation = sqrt($variance);

            if ($deviation <= 1e-12) {
                $excludedFeatures[$key] = 'Belum dipakai: nilainya sama di semua wilayah.';
                unset($completeFeatures[$key]);
                continue;
            }

            $means[$key] = $mean;
            $deviations[$key] = $deviation;
        }

        if ($completeFeatures === []) {
            return $this->unavailable($territories, [], $excludedFeatures);
        }

        $points = [];

        foreach ($territories as $territory) {
            $point = [];

            foreach ($completeFeatures as $key => $label) {
                $point[] = ((float) $territory['features'][$key] - $means[$key]) / $deviations[$key];
            }

            $points[] = $point;
        }

        $maxK = min(4, count($territories) - 1, count($this->uniquePoints($points)));
        $best = null;

        for ($k = 2; $k <= $maxK; $k++) {
            $candidate = $this->runKMeans($points, $k);

            if ($candidate === null) {
                continue;
            }

            $candidate['silhouette'] = $this->silhouette($points, $candidate['assignments'], $k);

            if ($best === null || $candidate['silhouette'] > $best['silhouette']) {
                $best = $candidate;
            }
        }

        if ($best === null) {
            return $this->unavailable($territories, $completeFeatures, $excludedFeatures);
        }

        $assignments = [];

        foreach ($territories as $index => $territory) {
            $assignments[$territory['id']] = $best['assignments'][$index] + 1;
        }

        $clusterLabels = $this->describeClusters($best['centroids'], $completeFeatures);

        return [
            'available' => true,
            'message' => null,
            'territory_count' => count($territories),
            'cluster_count' => $best['k'],
            'silhouette' => round($best['silhouette'], 3),
            'iterations' => $best['iterations'],
            'assignments' => $assignments,
            'cluster_labels' => $clusterLabels,
            'feature_keys' => array_keys($completeFeatures),
            'feature_labels' => $completeFeatures,
            'excluded_features' => $excludedFeatures,
            'initialization' => 'Farthest-first deterministik; nilai distandardisasi dengan z-score.',
            'selection' => 'Jumlah cluster dipilih dari nilai silhouette terbaik pada k=2 sampai min(4, n-1).',
        ];
    }

    private function runKMeans(array $points, int $k): ?array
    {
        $centroids = [$points[0]];

        while (count($centroids) < $k) {
            $farthestIndex = null;
            $farthestDistance = -1.0;

            foreach ($points as $index => $point) {
                $distance = min(array_map(fn ($centroid) => $this->distance($point, $centroid), $centroids));

                if ($distance > $farthestDistance && !in_array($point, $centroids, true)) {
                    $farthestDistance = $distance;
                    $farthestIndex = $index;
                }
            }

            if ($farthestIndex === null) {
                return null;
            }

            $centroids[] = $points[$farthestIndex];
        }

        $assignments = [];
        $iterations = 0;

        for ($iterations = 1; $iterations <= 100; $iterations++) {
            $nextAssignments = [];

            foreach ($points as $point) {
                $distances = array_map(fn ($centroid) => $this->distance($point, $centroid), $centroids);
                $nextAssignments[] = array_search(min($distances), $distances, true);
            }

            if ($nextAssignments === $assignments) {
                break;
            }

            $assignments = $nextAssignments;
            $nextCentroids = array_fill(0, $k, null);
            $counts = array_fill(0, $k, 0);

            foreach ($points as $index => $point) {
                $cluster = $assignments[$index];
                $counts[$cluster]++;
                $nextCentroids[$cluster] ??= array_fill(0, count($point), 0.0);

                foreach ($point as $dimension => $value) {
                    $nextCentroids[$cluster][$dimension] += $value;
                }
            }

            if (in_array(0, $counts, true)) {
                return null;
            }

            foreach ($nextCentroids as $cluster => $centroid) {
                $centroids[$cluster] = array_map(
                    fn ($value) => $value / $counts[$cluster],
                    $centroid,
                );
            }
        }

        if (count(array_unique($assignments)) !== $k) {
            return null;
        }

        return [
            'k' => $k,
            'assignments' => $assignments,
            'centroids' => $centroids,
            'iterations' => min($iterations, 100),
        ];
    }

    private function describeClusters(array $centroids, array $features): array
    {
        $descriptions = [
            'dependency_ratio' => 'anak dan lansia dibanding warga usia kerja',
            'lower_education_share' => 'pendidikan SMP ke bawah',
            'welfare_recipient_share' => 'penerima bantuan sosial',
            'unfit_housing_share' => 'kondisi rumah tidak layak',
            'msmes_per_1000_residents' => 'UMKM per 1.000 penduduk',
            'who_stunting_share' => 'anak dengan tinggi di bawah acuan umur',
        ];
        $labels = [];

        foreach ($centroids as $clusterIndex => $centroid) {
            $deviations = [];

            foreach (array_keys($features) as $dimension => $key) {
                $deviations[$key] = $centroid[$dimension];
            }

            uasort($deviations, fn ($first, $second) => abs($second) <=> abs($first));
            $highlights = [];

            foreach ($deviations as $key => $deviation) {
                if (abs($deviation) < 0.25 || count($highlights) === 2) {
                    break;
                }

                $direction = $deviation > 0 ? 'lebih tinggi' : 'lebih rendah';
                $highlights[] = ($descriptions[$key] ?? $features[$key]) . " {$direction} dari rata-rata";
            }

            $labels[$clusterIndex + 1] = $highlights === []
                ? 'Pola mendekati rata-rata'
                : implode(' dan ', $highlights);
        }

        return $labels;
    }

    private function silhouette(array $points, array $assignments, int $clusterCount): float
    {
        $scores = [];

        foreach ($points as $index => $point) {
            $ownCluster = $assignments[$index];
            $within = [];
            $between = array_fill(0, $clusterCount, []);

            foreach ($points as $otherIndex => $otherPoint) {
                if ($index === $otherIndex) {
                    continue;
                }

                $cluster = $assignments[$otherIndex];
                $distance = $this->distance($point, $otherPoint);

                if ($cluster === $ownCluster) {
                    $within[] = $distance;
                } else {
                    $between[$cluster][] = $distance;
                }
            }

            if ($within === []) {
                $scores[] = 0.0;
                continue;
            }

            $a = array_sum($within) / count($within);
            $otherClusterMeans = array_filter(array_map(
                fn ($distances) => $distances === [] ? null : array_sum($distances) / count($distances),
                $between,
            ), fn ($mean) => $mean !== null);
            $b = min($otherClusterMeans);
            $scores[] = max($a, $b) === 0.0 ? 0.0 : ($b - $a) / max($a, $b);
        }

        return array_sum($scores) / count($scores);
    }

    private function uniquePoints(array $points): array
    {
        $unique = [];

        foreach ($points as $point) {
            $unique[implode(',', array_map(fn ($value) => sprintf('%.10F', $value), $point))] = $point;
        }

        return array_values($unique);
    }

    private function distance(array $first, array $second): float
    {
        $squaredDistance = 0.0;

        foreach ($first as $dimension => $value) {
            $squaredDistance += ($value - $second[$dimension]) ** 2;
        }

        return sqrt($squaredDistance);
    }

    private function unavailable(array $territories, array $completeFeatures, array $excludedFeatures): array
    {
        return [
            'available' => false,
            'message' => count($territories) < 3
                ? 'Perlu data lengkap dari sedikitnya 3 wilayah agar pengelompokan bisa ditampilkan.'
                : 'Pengelompokan belum bisa dibuat karena data wilayah belum lengkap atau nilainya sama.',
            'territory_count' => count($territories),
            'cluster_count' => null,
            'silhouette' => null,
            'iterations' => null,
            'assignments' => [],
            'cluster_labels' => [],
            'feature_keys' => array_keys($completeFeatures),
            'feature_labels' => $completeFeatures,
            'excluded_features' => $excludedFeatures,
            'initialization' => 'Farthest-first deterministik; nilai distandardisasi dengan z-score.',
            'selection' => 'Jumlah cluster dipilih dari nilai silhouette terbaik pada k=2 sampai min(4, n-1).',
        ];
    }
}
