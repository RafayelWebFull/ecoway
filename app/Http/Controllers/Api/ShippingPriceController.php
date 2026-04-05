<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingPrice\CreateShippingPriceRequest;
use App\Http\Requests\ShippingPrice\GetShippingAreaRequest;
use App\Http\Requests\ShippingPrice\GetShippingPriceRequest;
use App\Http\Requests\ShippingPrice\UpdateShippingPriceRequest;
use App\Http\Resources\LocalCountryResource\LocalCountryRegionResource;
use App\Http\Resources\ShippingPrice\ShippingPriceResource;
use App\Services\ShippingPriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class ShippingPriceController extends Controller
{
    public function __construct(
        private readonly ShippingPriceService $shippingPriceService
    ) {}

    public function store(CreateShippingPriceRequest $request): ShippingPriceResource|JsonResponse
    {
        $sippingPrice = $this->shippingPriceService->store($request->validated());

        if ($sippingPrice) {
            return ShippingPriceResource::make($sippingPrice);
        }

        return $this->response400();
    }

    public function update(UpdateShippingPriceRequest $request, int $shippingPriceId): ShippingPriceResource|JsonResponse
    {
        $sippingPrice = $this->shippingPriceService->update($request->validated(), $shippingPriceId);

        if ($sippingPrice) {
            return ShippingPriceResource::make($sippingPrice);
        }

        return $this->response400();
    }

    public function getRegionShippingPrice(GetShippingPriceRequest $request): JsonResponse|ShippingPriceResource
    {
        $sippingPrice = $this->shippingPriceService->getRegionShippingPrice($request->validated());

        if ($sippingPrice) {
            return ShippingPriceResource::make($sippingPrice);
        }

        return $this->response400();
    }

    public function index(GetShippingAreaRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $sippingAreas = $this->shippingPriceService->getShippingAreas($request->validated());

        if ($sippingAreas) {
            return ShippingPriceResource::collection($sippingAreas);
        }

        return $this->response400();
    }

    public function getRegionsForShippingPrice(GetShippingAreaRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $regions = $this->shippingPriceService->getRegionsForShippingPrice($request->validated());

        if ($regions) {
            return LocalCountryRegionResource::collection($regions);
        }

        return $this->response400();
    }

    public function destroy(int $shippingPriceId): JsonResponse
    {
        $destroyStatus = $this->shippingPriceService->destroy($shippingPriceId);

        if ($destroyStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($destroyStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }
}
