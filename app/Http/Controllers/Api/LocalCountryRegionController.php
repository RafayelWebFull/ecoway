<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocalCountryRegion\GetLocalCountryRegionRequest;
use App\Http\Resources\LocalCountryResource\LocalCountryRegionResource;
use App\Services\LocalCountryRegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class LocalCountryRegionController extends Controller
{
    public function __construct(
        private readonly LocalCountryRegionService $localCountryRegionService
    ) {}

    public function index(GetLocalCountryRegionRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $localCountryRegions = $this->localCountryRegionService->getLocalCountryRegions($request->validated());

        if ($localCountryRegions) {
            return LocalCountryRegionResource::collection($localCountryRegions);
        }

        return $this->response400();
    }
}
