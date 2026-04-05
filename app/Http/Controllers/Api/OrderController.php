<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CancelOrderByPartnerRequest;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\GetOrdersForPartnerRequest;
use App\Http\Requests\Order\GetSingleOrderRequest;
use App\Http\Resources\Order\OrderResource;
use App\Http\Resources\Order\OrdersForPartnerResource;
use App\Http\Resources\Order\SingleOrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function store(CreateOrderRequest $request): JsonResponse|OrderResource
    {
        $order = $this->orderService->store($request->validated());

        if ($order) {
            return OrderResource::make($order);
        }

        return $this->response400();
    }

    public function getOrdersForPartner(GetOrdersForPartnerRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->orderService->getOrdersForPartner($request->validated());
        if ($orders) {
            return OrdersForPartnerResource::collection($orders);
        }

        return $this->response400();
    }

    public function exportOrders(GetOrdersForPartnerRequest $request): JsonResponse
    {
        $isExporting = $this->orderService->exportOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function show(
        int $orderId,
        GetSingleOrderRequest $request,
    ): JsonResponse|SingleOrderResource {
        $order = $this->orderService->getSingleOrder($orderId, $request->validated());

        if ($order) {
            return SingleOrderResource::make($order);
        }

        return $this->response400();
    }

    public function cancelByPartner(CancelOrderByPartnerRequest $request): JsonResponse
    {
        $isCanceled = $this->orderService->cancelByPartner($request->validated());

        if ($isCanceled) {
            return $this->response200();
        }

        return $this->response400();
    }
}
