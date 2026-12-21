<?php

namespace App\Services\Statistics;

use App\Models\ChildGrowthLog;

class ChildGrowthAssessmentService
{
    public function __construct(private GrowthZScoreService $growthZScoreService) {}

    public function latestByTerritory(): array
    {
        $latestByCitizen = [];
        $logs = ChildGrowthLog::query()
            ->with(['citizen.family.territory'])
            ->orderByDesc('measured_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        foreach ($logs as $log) {
            if (!$log->citizen || isset($latestByCitizen[$log->citizen_id])) {
                continue;
            }

            $latestByCitizen[$log->citizen_id] = $log;
        }

        $summary = [];

        foreach ($latestByCitizen as $log) {
            $territory = $log->citizen->family?->territory;

            if (!$territory) {
                continue;
            }

            $summary[$territory->id] ??= [
                'assessed' => 0,
                'not_assessable' => 0,
                'implausible' => 0,
                'severely_stunted' => 0,
                'stunted' => 0,
                'not_stunted' => 0,
                'tall' => 0,
            ];

            $assessment = $this->growthZScoreService->assess($log->citizen, $log);

            if ($assessment['status'] === 'valid') {
                $summary[$territory->id]['assessed']++;
                $summary[$territory->id][$assessment['classification']]++;
            } elseif ($assessment['status'] === 'implausible') {
                $summary[$territory->id]['implausible']++;
            } else {
                $summary[$territory->id]['not_assessable']++;
            }
        }

        return $summary;
    }
}
