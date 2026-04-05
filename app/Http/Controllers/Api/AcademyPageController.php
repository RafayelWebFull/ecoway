<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademyPage\CreateAcademyPageRequest;
use App\Http\Requests\AcademyPage\GetAcademyPageRequest;
use App\Http\Requests\AcademyPage\UpdateAcademyPageRequest;
use App\Http\Resources\AcademyPageResource\AcademyPageResource;
use App\Models\AcademyPage;
use App\Services\AcademyPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AcademyPageController extends Controller
{
    public function __construct(
        private readonly AcademyPageService $academyPageService
    ) {}

    public function store(
        CreateAcademyPageRequest $request
    ): JsonResponse|AcademyPageResource {
        $page = $this->academyPageService->store($request->validated());

        if ($page) {
            return AcademyPageResource::make($page);
        }

        return $this->response400();
    }

    public function update(
        UpdateAcademyPageRequest $request,
        AcademyPage $academyPage
    ): AcademyPageResource|JsonResponse {
        $page = $this->academyPageService->update($request->validated(), $academyPage);

        if ($page) {
            return AcademyPageResource::make($page);
        }

        return $this->response400();
    }

    public function index(GetAcademyPageRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $pages = $this->academyPageService->index($request->validated());

        if ($pages) {
            return AcademyPageResource::collection($pages);
        }

        return $this->response400();
    }

    public function show(
        string $academyPageSlug,
        GetAcademyPageRequest $request
    ): AcademyPageResource|JsonResponse
    {
        $page = $this->academyPageService->show($request->validated(), $academyPageSlug);

        if ($page) {
            return AcademyPageResource::make($page);
        }

        return $this->response400();
    }

    public function destroy(int $academyPageId): JsonResponse
    {
        $destroyStatus = $this->academyPageService->destroy($academyPageId);

        if ($destroyStatus) {
            return $this->response200();
        }

        return $this->response400();
    }
}
