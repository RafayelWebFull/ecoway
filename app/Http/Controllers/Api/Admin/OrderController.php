<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\ErrorMessageException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Order\GetListByNumberRequest;
use App\Http\Requests\Admin\Order\GetOrdersForCombineRequest;
use App\Http\Requests\Admin\Order\GetOrdersForRequest;
use App\Http\Requests\Admin\Order\GetProductPricedCountRequest;
use App\Http\Requests\Admin\Order\GetProductsForUpdateOrderRequest;
use App\Http\Requests\Admin\Order\UpdateOrderRequest;
use App\Http\Requests\Admin\PayForDeliveryByAdminRequest;
use App\Http\Requests\Order\ChangeOrderStatusForAdminRequest;
use App\Http\Requests\Order\ChangeOrderStatusRequest;
use App\Http\Requests\Order\GetSingleOrderRequest;
use App\Http\Resources\Admin\Order\GetOrdersByNumberResource;
use App\Http\Resources\Admin\Order\OrdersForAdminResource;
use App\Http\Resources\Admin\Order\SingleOrderResource;
use App\Http\Resources\Product\GetProductsForUpdateOrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function show(
        int $orderId,
        GetSingleOrderRequest $request
    ): JsonResponse|SingleOrderResource {
        $order = $this->orderService->getSingleOrderForRole($orderId, $request->validated());

        if ($order) {
            return SingleOrderResource::make($order);
        }

        return $this->response400();
    }

    /**
     * @throws ErrorMessageException
     */
    public function update(UpdateOrderRequest $request, int $orderId): JsonResponse
    {
        $isUpdated = $this->orderService->adminUpdateOrder($orderId, $request->validated());
        if ($isUpdated === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($isUpdated === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function exportOrders(GetOrdersForRequest $request): JsonResponse
    {
        $isExporting = $this->orderService->exportOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getOrders(GetOrdersForRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->orderService->getOrders($request->validated());

        if ($orders) {
            return OrdersForAdminResource::collection($orders);
        }

        return $this->response400();
    }

    public function payForDeliveryByAdmin(PayForDeliveryByAdminRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $isPaid = $this->orderService->payForDeliveryByAdmin($request->validated());

        if ($isPaid === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($isPaid === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function changeSelectedOrdersStatus(ChangeOrderStatusForAdminRequest $request): JsonResponse
    {
        $isChanged = $this->orderService->changeOrderStatusForAdmin($request->validated());

        if ($isChanged === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($isChanged === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function getOrdersByNumber(GetListByNumberRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->orderService->getOrdersByNumber($request->validated());

        if ($orders) {

            return GetOrdersByNumberResource::collection($orders);
        }

        return $this->response400();
    }

    public function getOrderIdsForCombine(GetOrdersForCombineRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $orders = $this->orderService->getOrdersForCombine($request->validated());

        if ($orders) {
            return GetOrdersByNumberResource::collection($orders);
        }

        return $this->response400();
    }

    public function changeOrderStatus(ChangeOrderStatusRequest $request): JsonResponse
    {
        $isChanged = $this->orderService->changeOrderStatus($request->validated());

        if ($isChanged) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getProductPricedCount(GetProductPricedCountRequest $getProductPricedCountRequest): array|JsonResponse
    {
        $productPricedCount = $this->orderService->getProductPricedCount($getProductPricedCountRequest->validated());

        if ($productPricedCount) {
            return $productPricedCount;
        }

        return $this->response400();
    }

    public function getProductsForUpdateOrder(GetProductsForUpdateOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->orderService->getProductsForUpdateOrder($request->validated());

        if ($products) {
            return GetProductsForUpdateOrderResource::collection($products);
        }

        return $this->response400();
    }
}
