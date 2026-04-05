<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bonus\GetIncomeInPeriodRequest;
use App\Http\Requests\Bonus\GetListOfBonusesRequest;
use App\Http\Resources\Bonus\GetListOfBonusesResource;
use App\Services\BonusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BonusController extends Controller
{
    public function __construct(
        private readonly BonusService $bonusService,
    ) {}

    public function getIncomeInPeriod(GetIncomeInPeriodRequest $request): JsonResponse|array
    {
        $bonuses = $this->bonusService->getIncomeInPeriod($request->validated());

        if ($bonuses) {
            return $bonuses;
        }

        return $this->response400();
    }

    public function getListOfBonuses(GetListOfBonusesRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $bonuses = $this->bonusService->getListOfBonuses($request->validated());

        if ($bonuses) {
            return GetListOfBonusesResource::collection($bonuses);
        }

        return $this->response400();
    }

    public function exportListOfBonuses(GetListOfBonusesRequest $request): JsonResponse
    {
        $isExporting = $this->bonusService->exportListOfBonuses($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }
}
