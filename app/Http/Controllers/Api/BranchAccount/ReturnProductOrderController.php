<?php

namespace App\Http\Controllers\Api\BranchAccount;

use App\Http\Controllers\Controller;
use App\Http\Requests\BranchAccount\CreateReturnProductOrderRequest;
use App\Http\Requests\BranchAccount\GetReturnProductOrderRequest;
use App\Http\Resources\BranchAccount\ReturnProductOrderResource;
use App\Services\ReturnProductOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ReturnProductOrderController extends Controller
{
    public function __construct(
        private readonly ReturnProductOrderService $returnProductOrderService,
    ) {}


    public function store(CreateReturnProductOrderRequest $request): ReturnProductOrderResource|JsonResponse
    {
        $order = $this->returnProductOrderService->create($request->validated());

        if ($order) {
            return ReturnProductOrderResource::make($order);
        }

        return $this->response400();
    }

    public function index(GetReturnProductOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $orders = $this->returnProductOrderService->index($request->validated());

        if ($orders) {
            return ReturnProductOrderResource::collection($orders);
        }

        return $this->response400();
    }
}
