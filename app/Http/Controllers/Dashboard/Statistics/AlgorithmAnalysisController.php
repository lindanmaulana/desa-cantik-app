<?php

namespace App\Http\Controllers\Dashboard\Statistics;

use App\Http\Controllers\Controller;
use App\Services\Statistics\TerritoryFeatureService;

class AlgorithmAnalysisController extends Controller
{
    public function __construct(private TerritoryFeatureService $territoryFeatureService) {}

    public function index()
    {
        $analysis = $this->territoryFeatureService->analyze();

        return view('dashboard.statistics.algorithms.index', compact('analysis'));
    }
}
