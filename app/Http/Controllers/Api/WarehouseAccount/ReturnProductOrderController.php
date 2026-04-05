<?php

namespace App\Http\Controllers\Api\WarehouseAccount;

use App\Http\Controllers\Controller;
use App\Http\Requests\WarehouseAccount\ChangeStatusRequest;
use App\Http\Requests\WarehouseAccount\GetReturnProductOrderRequest;
use App\Http\Resources\BranchAccount\ReturnProductOrderResource;
use App\Services\ReturnProductOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ReturnProductOrderController extends Controller
{
    public function __construct(
        private readonly ReturnProductOrderService $returnProductOrderService,
    ) {}

    public function getReturnProductOrders(GetReturnProductOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->returnProductOrderService->getReturnProductOrders($request->validated());

        if ($orders) {
            return ReturnProductOrderResource::collection($orders);
        }

        return $this->response400();
    }

    public function changeStatus(ChangeStatusRequest $request): JsonResponse|ReturnProductOrderResource
    {
        $order = $this->returnProductOrderService->changeStatusForRole($request->validated());

        if ($order) {
            return ReturnProductOrderResource::make($order);
        }

        return $this->response400();
    }
}
