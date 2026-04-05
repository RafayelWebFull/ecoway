<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LandingBanner\CreateLandingBannerRequest;
use App\Http\Requests\Admin\LandingBanner\UpdateLandingBannerRequest;
use App\Http\Resources\Admin\LandingBanner\LandingBannerResource;
use App\Services\LandingBannerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class LandingBannerController extends Controller
{
    public function __construct(
        private readonly LandingBannerService $bannerService,
    ) {}

    public function store(CreateLandingBannerRequest $request): LandingBannerResource|JsonResponse
    {
        $banner = $this->bannerService->store($request->validated());

        if ($banner) {
            return LandingBannerResource::make($banner);
        }

        return $this->response400();
    }

    public function index(): AnonymousResourceCollection|JsonResponse
    {
        $banners = $this->bannerService->index();

        if ($banners) {
            return LandingBannerResource::collection($banners);
        }

        return $this->response400();
    }

    public function getLandingBanner(): LandingBannerResource|JsonResponse
    {
        $banner = $this->bannerService->getLandingBanner();

        if ($banner) {
            return LandingBannerResource::make($banner);
        }

        return $this->response400();
    }

    public function update(UpdateLandingBannerRequest $request): JsonResponse
    {
        $isUpdated = $this->bannerService->update($request->validated());

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }
}
