<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Page\CreatePageRequest;
use App\Http\Requests\Admin\Page\GetPagesRequest;
use App\Http\Requests\Admin\Page\GetSinglePageRequest;
use App\Http\Requests\Admin\Page\UpdateForFooterRequest;
use App\Http\Resources\Admin\Page\GetPagesResource;
use App\Services\PageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PageController extends Controller
{
    public function __construct(
        private readonly PageService $pageService
    ) {}

    public function store(CreatePageRequest $request): JsonResponse
    {
        $isCreated = $this->pageService->updateOrCreate($request->validated());

        if ($isCreated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function destroy(int $pageId): JsonResponse
    {
        $isDeleted = $this->pageService->deletePage($pageId);

        if ($isDeleted) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function index(GetPagesRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $pages = $this->pageService->index($request->validated());

        if ($pages) {
            return GetPagesResource::collection($pages);
        }

        return $this->response400();
    }

    public function show(int $pageId, GetSinglePageRequest $request): JsonResponse|GetPagesResource
    {
        $page = $this->pageService->getSinglePage($pageId, $request->validated());

        if ($page) {
            return GetPagesResource::make($page);
        }

        return $this->response400();
    }

    public function getForFooter(GetPagesRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $pages = $this->pageService->getForFooter($request->validated());

        if ($pages) {
            return GetPagesResource::collection($pages);
        }

        return $this->response400();
    }

    public function updateForFooter(UpdateForFooterRequest $request): JsonResponse
    {
        $isUpdated = $this->pageService->updateForFooter($request->validated());

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }
}
