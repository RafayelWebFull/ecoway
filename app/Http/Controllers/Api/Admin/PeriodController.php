<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Period\GetPeriodListRequest;
use App\Http\Requests\Admin\Period\UpdatePeriodRequest;
use App\Http\Resources\Admin\Period\PeriodListResource;
use App\Http\Resources\Period\PeriodStartDateResource;
use App\Services\PeriodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PeriodController extends Controller
{
    public function __construct(
        private readonly PeriodService $periodService
    ) {}

    public function index(GetPeriodListRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $periods = $this->periodService->getPeriodList($request->validated());

        if ($periods) {
            return PeriodListResource::collection($periods);
        }

        return $this->response400();
    }

    public function update(UpdatePeriodRequest $request, int $periodId): JsonResponse
    {
        $isUpdated = $this->periodService->updatePeriod($request->validated(), $periodId);

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function exportPeriods(): JsonResponse
    {
        $isExporting = $this->periodService->exportPeriods();

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getCurrentPeriodDate(): PeriodStartDateResource|JsonResponse
    {
        $periodDate = $this->periodService->getCurrentPeriodDate();

        if ($periodDate) {
            return PeriodStartDateResource::make($periodDate);
        }

        return $this->response400();
    }
}
