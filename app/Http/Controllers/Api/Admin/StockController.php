<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Stock\GetGeneralStockTransactionRequest;
use App\Http\Requests\Admin\Stock\GetProductsForStockOrderRequest;
use App\Http\Requests\Admin\Stock\GetProductsFromBranchStockRequest;
use App\Http\Requests\Admin\Stock\GetProductsFromGeneralRequest;
use App\Http\Requests\Admin\Stock\MoveProductAnotherStockRequest;
use App\Http\Requests\Admin\Stock\UnloadProductFromStockRequest;
use App\Http\Requests\BranchAccount\GetAllProductsForBranchOrderRequest;
use App\Http\Requests\BranchAccount\GetBranchStockBalanceRequest;
use App\Http\Requests\BranchAccount\GetProductsForBranchOrderRequest;
use App\Http\Requests\BranchAccount\UpdateBranchStockBalanceCountRequest;
use App\Http\Resources\BranchAccount\GetAllProductsForBranchOrderResource;
use App\Http\Resources\BranchAccount\GetBranchStockBalanceResource;
use App\Http\Resources\BranchAccount\GetProductFromBranchStockResource;
use App\Http\Resources\BranchAccount\GetProductsForBranchOrderResource;
use App\Http\Resources\Stock\GeneralStockTransactionResource;
use App\Http\Resources\Stock\GetProductsForStockOrderResource;
use App\Http\Resources\Stock\GetProductsFromGeneralResource;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StockController extends Controller
{
    public function __construct(
        private readonly StockService $stockService
    ) {}

    public function getProductsFromGeneral(GetProductsFromGeneralRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->stockService->getProductsFromGeneral($request->validated());

        if ($products) {
            return GetProductsFromGeneralResource::collection($products);
        }

        return $this->response400();
    }

    public function moveProductAnotherStock(MoveProductAnotherStockRequest $request): JsonResponse
    {
        $moveStatus = $this->stockService->moveProductAnotherStock($request->validated());

        if ($moveStatus) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getGeneralStockTransactions(GetGeneralStockTransactionRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $transactions = $this->stockService->getGeneralStockTransactions($request->validated());

        if ($transactions) {
            return GeneralStockTransactionResource::collection($transactions);
        }

        return $this->response400();
    }

    public function unloadItemFromStock(UnloadProductFromStockRequest $request): JsonResponse
    {
        $unloadedStatus = $this->stockService->unloadItemFromStock($request->validated());

        if ($unloadedStatus) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function exportGeneralStockTransactions(GetGeneralStockTransactionRequest $request): JsonResponse
    {
        $isExporting = $this->stockService->exportGeneralStockTransactions($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getProductsForStockOrder(GetProductsForStockOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->stockService->getProductsForStockOrder($request->validated());

        if ($products) {
            return GetProductsForStockOrderResource::collection($products);
        }

        return $this->response400();
    }

    public function getProductsForBranchOrder(GetProductsForBranchOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->stockService->getProductsForBranchOrder($request->validated());

        if ($products) {
            return GetProductsForBranchOrderResource::collection($products);
        }

        return $this->response400();
    }

    public function getBranchStockBalances(GetBranchStockBalanceRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->stockService->getBranchStockBalances($request->validated());

        if ($products) {
            return GetBranchStockBalanceResource::collection($products);
        }

        return $this->response400();
    }

    public function updateBranchStockBalanceCount(UpdateBranchStockBalanceCountRequest $request): JsonResponse
    {
        $isUpdated = $this->stockService->updateBranchStockBalanceCount($request->validated());

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function exportBranchStockBalances(GetBranchStockBalanceRequest $request): JsonResponse
    {
        $isExporting = $this->stockService->exportBranchStockBalances($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getAllProductsForBranchOrder(GetAllProductsForBranchOrderRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->stockService->getAllProductsForBranchOrder($request->validated());

        if ($products) {
            return GetAllProductsForBranchOrderResource::collection($products);
        }

        return $this->response400();
    }

    public function getProductsFromBranchStock(GetProductsFromBranchStockRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->stockService->getProductsFromBranchStock($request->validated());

        if ($products) {
            return GetProductFromBranchStockResource::collection($products);
        }

        return $this->response400();
    }

    public function exportProductsFromBranchStock(GetProductsFromBranchStockRequest $request): JsonResponse
    {
        $isExporting = $this->stockService->exportProductsFromBranchStock($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }
}
