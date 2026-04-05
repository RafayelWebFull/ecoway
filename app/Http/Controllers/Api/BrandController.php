<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Brand\CreateBrandRequest;
use App\Http\Requests\Brand\FilterBrandRequest;
use App\Http\Requests\Brand\GetSingleBrandRequest;
use App\Http\Requests\Brand\UpdateBrandRequest;
use App\Http\Requests\Brand\UpdatePriorityStatusRequest;
use App\Http\Resources\Brand\BrandResource;
use App\Http\Resources\Brand\FilterBrandResource;
use App\Http\Resources\Brand\SingleBrandResource;
use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class BrandController extends Controller
{
    public function __construct(
        public readonly BrandService $brandsService
    ) {}

    public function index(FilterBrandRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $brands = $this->brandsService->index($request->validated());

        if ($brands) {
            return FilterBrandResource::collection($brands);
        }

        return $this->response400();
    }

    public function show(int $brandId, GetSingleBrandRequest $request): SingleBrandResource|JsonResponse
    {
        $brand = $this->brandsService->getSingleBrand($brandId, $request->validated());

        if ($brand) {
            return SingleBrandResource::make($brand);
        }

        return $this->response400();
    }

    public function store(CreateBrandRequest $request): JsonResponse
    {
        $brand = $this->brandsService->store($request->validated());

        if ($brand) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function update(UpdateBrandRequest $request, Brand $brand): BrandResource|JsonResponse
    {
        $brand = $this->brandsService->update($request->validated(), $brand);

        if ($brand) {
            return BrandResource::make($brand);
        }

        return $this->response400();
    }

    public function destroy(Brand $brand): JsonResponse
    {
        $destroyStatus = $this->brandsService->destroy($brand);

        if ($destroyStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($destroyStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function updatePriorityStatus(UpdatePriorityStatusRequest $request): JsonResponse
    {
        $isUpdated = $this->brandsService->updatePriorityStatus($request->validated());

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }
}
