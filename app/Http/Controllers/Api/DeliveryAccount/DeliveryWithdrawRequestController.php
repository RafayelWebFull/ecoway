<?php

namespace App\Http\Controllers\Api\DeliveryAccount;

use App\Exceptions\ErrorMessageException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\FinancialPasswordMiddleware;
use App\Http\Requests\DeliverAccount\ChangeDeliveryRequestStatusRequest;
use App\Http\Requests\DeliverAccount\CheckFinancePasswordRequest;
use App\Http\Requests\DeliverAccount\CreateDeliveryWithdrawRequestRequest;
use App\Http\Requests\DeliverAccount\ExportDeliveryWithdrawRequestOrderRequest;
use App\Http\Requests\DeliverAccount\GetAnReadDeliveryRequests;
use App\Http\Requests\DeliverAccount\GetDeliveryWithdrawRequestRequest;
use App\Http\Requests\DeliverAccount\MakeReadDeliveryRequestsRequest;
use App\Http\Resources\DeliveryAccount\DeliveryWithdrawRequestResource;
use App\Services\DeliveryWithdrawRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class DeliveryWithdrawRequestController extends Controller
{
    public function __construct(
        private readonly DeliveryWithdrawRequestService $deliveryWithdrawRequestService,
    ) {
        $this->middleware(FinancialPasswordMiddleware::class)->only('store');
    }

    /**
     * @throws ErrorMessageException
     */
    public function store(CreateDeliveryWithdrawRequestRequest $request): JsonResponse
    {
        $isCreated = $this->deliveryWithdrawRequestService->store($request->validated());

        if ($isCreated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function index(GetDeliveryWithdrawRequestRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $requests = $this->deliveryWithdrawRequestService->index($request->validated());

        if ($requests) {
            return DeliveryWithdrawRequestResource::collection($requests);
        }

        return $this->response400();
    }

    public function getOrdersInfo(CreateDeliveryWithdrawRequestRequest $request): array|JsonResponse
    {
        $ordersInfo = $this->deliveryWithdrawRequestService->getOrdersInfo($request->validated());

        if ($ordersInfo || $ordersInfo === []) {
            return $ordersInfo;
        }

        return $this->response400();
    }

    public function exportDeliveryWithdrawRequests(GetDeliveryWithdrawRequestRequest $request): JsonResponse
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

    public function getActiveDeliveryRequests(GetAnReadDeliveryRequests $request): JsonResponse|AnonymousResourceCollection
    {
        $requests = $this->deliveryWithdrawRequestService->getActiveDeliveryRequests($request->validated());

        if ($requests) {
            return DeliveryWithdrawRequestResource::collection($requests);
        }

        return $this->response400();
    }

    public function changeDeliveryRequestStatus(ChangeDeliveryRequestStatusRequest $request): JsonResponse
    {
        $isChanged = $this->deliveryWithdrawRequestService->changeDeliveryRequestStatus($request->validated());

        if ($isChanged) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function checkFinancePassword(CheckFinancePasswordRequest $request): JsonResponse
    {
        $isValid = $this->deliveryWithdrawRequestService->checkFinancePassword($request->validated());

        if ($isValid) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function makeReadDeliveryRequests(MakeReadDeliveryRequestsRequest $request): JsonResponse
    {
        $isChanged = $this->deliveryWithdrawRequestService->makeReadDeliveryRequests($request->validated());

        if ($isChanged) {
            return $this->response200();
        }

        return $this->response400();
    }
}
