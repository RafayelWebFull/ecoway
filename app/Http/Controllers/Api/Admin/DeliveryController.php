<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Delivery\GetDeliveryOrdersRequest;
use App\Http\Requests\DeliverAccount\ExportDeliveryWithdrawRequestOrderRequest;
use App\Http\Requests\Order\ChangeDeliveryOrderStatusRequest;
use App\Http\Resources\DeliveryAccount\Order\OrdersForDeliveryAccountResource;
use App\Services\DeliveryWithdrawRequestService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class DeliveryController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DeliveryWithdrawRequestService $deliveryWithdrawRequestService,
    ) {}

    public function getDeliveryOrders(GetDeliveryOrdersRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->orderService->getDeliveryOrders($request->validated());

        if ($orders) {
            return OrdersForDeliveryAccountResource::collection($orders);
        }

        return $this->response400();
    }

    public function exportDeliveryWithdrawRequests(GetDeliveryOrdersRequest $request): JsonResponse
    {
        $isExporting = $this->deliveryWithdrawRequestService->exportDeliveryWithdrawRequests($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function exportDeliveryWithdrawRequestOrders(ExportDeliveryWithdrawRequestOrderRequest $request): JsonResponse
    {
        $isExporting = $this->deliveryWithdrawRequestService->exportDeliveryWithdrawRequestOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function exportDeliveryOrders(GetDeliveryOrdersRequest $request): JsonResponse
    {
        $isExporting = $this->orderService->exportDeliveryOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function changeDeliveryOrderStatus(ChangeDeliveryOrderStatusRequest $request): JsonResponse
    {
        $isChanged = $this->orderService->changeOrderStatus($request->validated());

        if ($isChanged) {
            return $this->response200();
        }

        return $this->response400();
    }
}
