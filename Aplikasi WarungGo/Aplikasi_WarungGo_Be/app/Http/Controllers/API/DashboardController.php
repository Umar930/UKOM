<?php

namespace App\Http\Controllers\API;

use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends BaseController
{

    public function __construct(
        private ReportService $reportService
    ) {}

    /**
     * Get dashboard summary
     * 
     * @return JsonResponse
     */
    public function summary(): JsonResponse
    {
        $summary = $this->reportService->getDashboardSummary();

        return $this->successResponse($summary);
    }
}
