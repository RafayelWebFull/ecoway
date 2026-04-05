<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockOrder\CreateStockOrderRequest;
use App\Http\Requests\Admin\StockOrder\GetSingleStockOrderRequest;
use App\Http\Requests\Admin\StockOrder\GetStockOrderRequest;
use App\Http\Requests\Admin\StockOrder\UpdateStockOrderRequest;
use App\Http\Requests\BranchAccount\ChangeStockOrderStatusRequest;
use App\Http\Requests\BranchAccount\GetBranchStockOrderRequest;
use App\Http\Resources\BranchAccount\BranchSingleStockOrderResource;
use App\Http\Resources\BranchAccount\GetBranchStockOrderResource;
use App\Http\Resources\StockOrder\SingleStockOrderResource;
use App\Http\Resources\StockOrder\StockOrderResource;
use App\Services\StockOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class StockOrderController extends Controller
{
    public function __construct(
        private readonly StockOrderService $stockOrderService
    ) {}

    public function store(CreateStockOrderRequest $request): StockOrderResource|JsonResponse
    {
        $stockOrders = $this->stockOrderService->createStockOrder($request->validated());

        if ($stockOrders) {
            return StockOrderResource::make($stockOrders);
        }

        return $this->response400();
    }

    public function update(UpdateStockOrderRequest $request, int $stockOrderId): SingleStockOrderResource|JsonResponse
    {
        $stockOrder = $this->stockOrderService->updateStockOrder($stockOrderId, $request->validated());

        if ($stockOrder) {
            return SingleStockOrderResource::make($stockOrder);
        }

        return $this->response400();
    }

    public function index(GetStockOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $stockOrders = $this->stockOrderService->getStockOrders($request->validated());

        if ($stockOrders) {
            return StockOrderResource::collection($stockOrders);
        }

        return $this->response400();
    }

    public function exportStockOrders(GetStockOrderRequest $request): JsonResponse
    {
        $isExporting = $this->stockOrderService->exportStockOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function cancelOrder(int $stockOrderId): JsonResponse
    {
        $isCanceled = $this->stockOrderService->cancelOrder($stockOrderId);

        if ($isCanceled === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($isCanceled === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function show(GetSingleStockOrderRequest $request, int $stockOrderId): SingleStockOrderResource|JsonResponse
    {
        $stockOrder = $this->stockOrderService->getSingleStockOrder($stockOrderId, $request->validated());

        if ($stockOrder) {
            return SingleStockOrderResource::make($stockOrder);
        }

        return $this->response400();
    }

    public function getBranchStockOrders(GetBranchStockOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->stockOrderService->getBranchStockOrders($request->validated());

        if ($orders) {
            return GetBranchStockOrderResource::collection($orders);
        }

        return $this->response400();
    }

    public function changeStockOrderStatusByBranch(ChangeStockOrderStatusRequest $request): JsonResponse
    {
        $isChanged = $this->stockOrderService->changeStockOrderStatusByBranch($request->validated());

        if ($isChanged) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getBranchSingleStockOrder(GetSingleStockOrderRequest $request, int $stockOrderId): BranchSingleStockOrderResource|JsonResponse
    {
        $order = $this->stockOrderService->getBranchSingleStockOrder($stockOrderId, $request->validated());

        if ($order) {
            return BranchSingleStockOrderResource::make($order);
        }

        return $this->response400();
    }

    public function exportBranchStockOrders(GetBranchStockOrderRequest $request): JsonResponse
    {
        $isExporting = $this->stockOrderService->exportBranchStockOrders($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }


}
