<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Banner\BannerRequest;
use App\Http\Resources\Banner\BannerCollection;
use App\Services\BannerService;
use Illuminate\Http\JsonResponse;

final class BannerController extends Controller
{
    public function __construct(
        private readonly BannerService $bannerService
    ) {}

    public function store(BannerRequest $request): JsonResponse|BannerCollection
    {
        $banner = $this->bannerService->createOrUpdateBanner($request->validated());

        if ($banner) {
            return $this->index();
        }

        return $this->response400();
    }

    public function index(): JsonResponse|BannerCollection
    {
        $banner = $this->bannerService->index();

        if ($banner) {
            return new BannerCollection($banner);
        }

        return $this->response400();
    }
}
