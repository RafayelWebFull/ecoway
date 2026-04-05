<?php

namespace App\Http\Controllers\Api\BranchAccount;

use App\Http\Controllers\Controller;
use App\Http\Requests\BranchAccount\CreateBranchOrderRequest;
use App\Http\Requests\Order\GetOrderListForCombineRequest;
use App\Http\Resources\CombinedOrder\OrderForCombineResource;
use App\Http\Resources\Order\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}


    public function createBranchOrder(CreateBranchOrderRequest $request): JsonResponse|OrderResource
    {
        $order = $this->orderService->createBranchOrder($request->validated());

        if ($order) {
            return OrderResource::make($order);
        }

        return $this->response400();
    }

    public function getOrderListForCombine(GetOrderListForCombineRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->orderService->getOrderListForCombine($request->validated());

        if ($orders) {
            return OrderForCombineResource::collection($orders);
        }

        return $this->response400();
    }
}
