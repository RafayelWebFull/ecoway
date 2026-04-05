<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InformationManagementPage\CreateInformationManagementPageRequest;
use App\Http\Requests\InformationManagementPage\GetInformationManagementPageRequest;
use App\Http\Requests\InformationManagementPage\UpdateInformationManagementPageRequest;
use App\Http\Resources\InformationManagementPage\InformationManagementPageResource;
use App\Models\InformationManagementPage;
use App\Services\InformationManagementPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class InformationManagementPageController extends Controller
{
    public function __construct(
        private readonly InformationManagementPageService $informationManagementPageService
    ) {}

    public function store(
        CreateInformationManagementPageRequest $request
    ): JsonResponse|InformationManagementPageResource {
        $page = $this->informationManagementPageService->store($request->validated());

        if ($page) {
            return InformationManagementPageResource::make($page);
        }

        return $this->response400();
    }

    public function update(
        UpdateInformationManagementPageRequest $request,
        InformationManagementPage $informationManagementPage
    ): InformationManagementPageResource|JsonResponse {

        $page = $this->informationManagementPageService->update($request->validated(), $informationManagementPage);

        if ($page) {
            return InformationManagementPageResource::make($page);
        }

        return $this->response400();
    }

    public function index(): AnonymousResourceCollection|JsonResponse
    {
        $pages = $this->informationManagementPageService->index();

        if ($pages) {
            return InformationManagementPageResource::collection($pages);
        }

        return $this->response400();
    }

    public function show(
        string $informationManagementPageSlug,
        GetInformationManagementPageRequest $request
    ): InformationManagementPageResource|JsonResponse {
        $page = $this->informationManagementPageService->show($informationManagementPageSlug, $request->validated());

        if ($page) {
            return InformationManagementPageResource::make($page);
        }

        return $this->response400();
    }

    public function destroy(int $informationManagementPageId): JsonResponse
    {
        $destroyStatus = $this->informationManagementPageService->destroy($informationManagementPageId);

        if ($destroyStatus) {
            return $this->response200();
        }

        return $this->response400();
    }
}
