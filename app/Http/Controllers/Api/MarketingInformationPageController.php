<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketingInformationPage\CreateMarketingInformationPageRequest;
use App\Http\Requests\MarketingInformationPage\GetMarketingInformationPageRequest;
use App\Http\Requests\MarketingInformationPage\UpdateMarketingInformationPageRequest;
use App\Http\Resources\MarketingInformationPageResource\MarketingInformationPageResource;
use App\Models\MarketingInformationPage;
use App\Services\MarketingInformationPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class MarketingInformationPageController extends Controller
{
    public function __construct(
        private readonly MarketingInformationPageService $marketingInformationPageService
    ) {}

    public function store(
        CreateMarketingInformationPageRequest $request
    ): JsonResponse|MarketingInformationPageResource {
        $page = $this->marketingInformationPageService->store($request->validated());

        if ($page) {
            return MarketingInformationPageResource::make($page);
        }

        return $this->response400();
    }

    public function update(
        UpdateMarketingInformationPageRequest $request,
        MarketingInformationPage $marketingInformationPage
    ): MarketingInformationPageResource|JsonResponse {

        $page = $this->marketingInformationPageService->update($request->validated(), $marketingInformationPage);

        if ($page) {
            return MarketingInformationPageResource::make($page);
        }

        return $this->response400();
    }

    public function index(GetMarketingInformationPageRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $pages = $this->marketingInformationPageService->index($request->validated());

        if ($pages) {
            return MarketingInformationPageResource::collection($pages);
        }

        return $this->response400();
    }

    public function show(
        string $marketingInformationPageSlug,
        GetMarketingInformationPageRequest $request
    ): MarketingInformationPageResource|JsonResponse {
        $page = $this->marketingInformationPageService->show($request->validated(), $marketingInformationPageSlug);

        if ($page) {
            return MarketingInformationPageResource::make($page);
        }

        return $this->response400();
    }

    public function destroy(int $marketingInformationPageId): JsonResponse
    {
        $destroyStatus = $this->marketingInformationPageService->destroy($marketingInformationPageId);

        if ($destroyStatus) {
            return $this->response200();
        }

        return $this->response400();
    }
}
