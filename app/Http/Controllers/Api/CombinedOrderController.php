<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CombinedOrder\CreateCombinedOrderRequest;
use App\Http\Requests\CombinedOrder\GetCombinedOrderRequest;
use App\Http\Requests\CombinedOrder\UpdateCombineOrderRequest;
use App\Http\Resources\CombinedOrder\CombinedOrderResource;
use App\Http\Resources\CombinedOrder\GetCombinedOrderResource;
use App\Http\Resources\CombinedOrder\SingleCombinedOrderResource;
use App\Services\CombinedOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CombinedOrderController extends Controller
{
    public function __construct(
        private readonly CombinedOrderService $combinedOrderService,
    ) {}

    public function store(CreateCombinedOrderRequest $request): JsonResponse|CombinedOrderResource
    {
        $combinedOrder = $this->combinedOrderService->combineOrders($request->validated());

        if ($combinedOrder) {
            return CombinedOrderResource::make($combinedOrder);
        }

        return $this->response400();
    }

    public function index(GetCombinedOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $combinedOrders = $this->combinedOrderService->getCombinedOrders($request->validated());

        if ($combinedOrders) {
            return GetCombinedOrderResource::collection($combinedOrders);
        }

        return $this->response400();
    }

    public function show(int $combinedOrderId): SingleCombinedOrderResource|JsonResponse
    {
        $combinedOrder = $this->combinedOrderService->getSingleCombinedOrder($combinedOrderId);

        if ($combinedOrder) {
            return SingleCombinedOrderResource::make($combinedOrder);
        }

        return $this->response400();
    }

    public function update(UpdateCombineOrderRequest $request, int $combineOrderId): SingleCombinedOrderResource|JsonResponse
    {
        $combinedOrder = $this->combinedOrderService->updateCombineOrder($request->validated(), $combineOrderId);

        if ($combinedOrder) {
            return SingleCombinedOrderResource::make($combinedOrder);
        }

        return $this->response400();
    }
}
