<?php

use App\Services\Statistics\TerritoryKMeansService;

it('clusters standardized territory indicators reproducibly and selects a silhouette score', function () {
    $territories = [
        ['id' => 'a', 'features' => ['a' => 1.0, 'b' => 2.0]],
        ['id' => 'b', 'features' => ['a' => 1.1, 'b' => 2.2]],
        ['id' => 'c', 'features' => ['a' => 10.0, 'b' => 9.0]],
        ['id' => 'd', 'features' => ['a' => 10.2, 'b' => 9.1]],
    ];

    $first = (new TerritoryKMeansService)->cluster($territories, ['a' => 'Indikator A', 'b' => 'Indikator B']);
    $second = (new TerritoryKMeansService)->cluster($territories, ['a' => 'Indikator A', 'b' => 'Indikator B']);

    expect($first['available'])->toBeTrue()
        ->and($first['cluster_count'])->toBe(2)
        ->and($first['silhouette'])->toBeGreaterThan(0.9)
        ->and($first['assignments'])->toBe($second['assignments'])
        ->and($first['cluster_labels'])->toHaveCount(2)
        ->and(array_values($first['cluster_labels']))->not->toContain('Kelompok 1')
        ->and(count(array_unique($first['assignments'])))->toBe(2);
});

it('excludes incomplete features without imputing their values', function () {
    $territories = [
        ['id' => 'a', 'features' => ['complete' => 0.0, 'missing' => 1.0]],
        ['id' => 'b', 'features' => ['complete' => 1.0, 'missing' => null]],
        ['id' => 'c', 'features' => ['complete' => 2.0, 'missing' => 3.0]],
    ];

    $result = (new TerritoryKMeansService)->cluster(
        $territories,
        ['complete' => 'Lengkap', 'missing' => 'Tidak lengkap'],
    );

    expect($result['available'])->toBeTrue()
        ->and($result['feature_keys'])->toBe(['complete'])
        ->and($result['excluded_features']['missing'])->toContain('Belum dipakai: masih ada wilayah');
});

it('reports when there are too few territories to cluster', function () {
    $result = (new TerritoryKMeansService)->cluster(
        [
            ['id' => 'a', 'features' => ['indicator' => 1.0]],
            ['id' => 'b', 'features' => ['indicator' => 2.0]],
        ],
        ['indicator' => 'Indikator'],
    );

    expect($result['available'])->toBeFalse()
        ->and($result['message'])->toContain('sedikitnya 3 wilayah');
});
