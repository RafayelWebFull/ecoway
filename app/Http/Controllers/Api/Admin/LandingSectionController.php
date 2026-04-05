<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LandingSection\UpdateLandingSectionRequest;
use App\Http\Requests\GetLandingSectionRequest;
use App\Http\Resources\Admin\LadingSection\LandingSectionResource;
use App\Services\LandingSectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class LandingSectionController extends Controller
{
    public function __construct(
        private readonly LandingSectionService $landingSectionService,
    ) {}

    public function update(UpdateLandingSectionRequest $request, int $sectionId): JsonResponse
    {
        $isUpdated = $this->landingSectionService->update($request->validated(), $sectionId);

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function index(GetLandingSectionRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $sections = $this->landingSectionService->index($request->validated());

        if ($sections) {
            return LandingSectionResource::collection($sections);
        }

        return $this->response400();
    }

    public function getForLanding(GetLandingSectionRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $sections = $this->landingSectionService->getForLanding($request->validated());

        if ($sections) {
            return LandingSectionResource::collection($sections);
        }

        return $this->response400();
    }
}
