<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockAnalytics\GetStockAnalyticsRequest;
use App\Services\StockAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

final class StockAnalyticsController extends Controller
{
    public function __construct(
        private readonly StockAnalyticsService $stockAnalyticsService
    ) {}

    public function getStockAnalytics(GetStockAnalyticsRequest $getStockAnalyticsRequest): JsonResponse
    {
        $products = $this->stockAnalyticsService->getStockAnalytics($getStockAnalyticsRequest->validated());

        if ($products) {
            return $products;
        }

        return $this->response400();
    }

    public function exportStockAnalytics(GetStockAnalyticsRequest $getStockAnalyticsRequest): JsonResponse
    {
        $isExporting = $this->stockAnalyticsService->exportStockAnalytics($getStockAnalyticsRequest->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getStockAnalyticsWithCurrency(GetStockAnalyticsRequest $getStockAnalyticsRequest): LengthAwarePaginator|JsonResponse
    {
        $products = $this->stockAnalyticsService->getStockAnalyticsWithCurrency($getStockAnalyticsRequest->validated());

        if ($products) {
            return $products;
        }

        return $this->response400();
    }

    public function exportStockAnalyticsWithCurrency(GetStockAnalyticsRequest $getStockAnalyticsRequest): JsonResponse
    {
        $isExporting = $this->stockAnalyticsService->exportStockAnalyticsWithCurrency($getStockAnalyticsRequest->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }
}
