<?php

namespace App\Http\Controllers\Api\DeliveryAccount;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliverAccount\ChangeSelectedOrdersStatusRequest;
use App\Http\Requests\DeliverAccount\GetCombinedOrdersForDeliveryAccountRequest;
use App\Http\Requests\DeliverAccount\GetOrdersForDeliveryAccountRequest;
use App\Http\Resources\DeliveryAccount\Order\CombinedOrdersForDeliveryAccountResource;
use App\Http\Resources\DeliveryAccount\Order\OrdersForDeliveryAccountResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function getOrdersForDeliveryAccount(GetOrdersForDeliveryAccountRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->orderService->getOrdersForDeliveryAccount($request->validated());

        if ($orders) {
            return OrdersForDeliveryAccountResource::collection($orders);
        }

        return $this->response400();
    }

    public function getCombinedOrdersForDeliveryAccount(GetCombinedOrdersForDeliveryAccountRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->orderService->getCombinedOrdersForDeliveryAccount($request->validated());

        if ($orders) {
            return CombinedOrdersForDeliveryAccountResource::collection($orders);
        }

        return $this->response400();
    }

    public function exportOrders(GetOrdersForDeliveryAccountRequest $request): JsonResponse
    {
        $isExporting = $this->orderService->exportDeliveryAccountOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function exportCombinedOrders(GetCombinedOrdersForDeliveryAccountRequest $request): JsonResponse
    {
        $isExporting = $this->orderService->exportDeliveryAccountCombinedOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function changeSelectedOrdersStatus(ChangeSelectedOrdersStatusRequest $request): JsonResponse
    {
        $isChanged = $this->orderService->changeOrderStatusForDelivery($request->validated());

        if ($isChanged) {
            return $this->response200();
        }

        return $this->response400();
    }
}
