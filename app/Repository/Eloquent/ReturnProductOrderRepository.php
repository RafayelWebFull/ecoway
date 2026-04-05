<?php

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\GetReturnProductOrderRequestFormatterInterface;
use App\Models\ReturnProductOrder;
use App\Repository\ReturnProductOrderRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class ReturnProductOrderRepository extends BaseRepository implements ReturnProductOrderRepositoryInterface
{
    public function __construct(
        ReturnProductOrder $model
    ) {
        parent::__construct($model);
    }

    public function getBranchReturnProductOrders(
        GetReturnProductOrderRequestFormatterInterface $formatedFilters,
        int $branchId,
    ): LengthAwarePaginator {
        $status = $formatedFilters->getStatus();
        $productCode = $formatedFilters->getProductColorCode();
        $languageCode = $formatedFilters->getLanguageCode();
        $perPage = $formatedFilters->getPerPage();

        return $this->model
            ->where('branch_id', $branchId)
            ->when($status, function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->when($productCode, function ($query) use ($productCode) {
                return $query->whereHas('returnProductColors.stockWithTrashed.productColor', function ($query) use ($productCode) {
                    $query->where('code', 'LIKE', "%$productCode%");
                });
            })
            ->with('returnProductColors', function ($query) use ($languageCode) {
                $query->with(['stockWithTrashed' => function ($query) use ($languageCode) {
                    $query->with([
                        'productColor' => function ($query) use ($languageCode) {
                            $query->withTrashed()->with([
                                'translations' => function ($query) use ($languageCode) {
                                    $query->when($languageCode, function ($query) use ($languageCode) {
                                        $query->whereHas('language', function ($query) use ($languageCode) {
                                            $query->where('locale', $languageCode);
                                        });
                                    });
                                },
                            ]);
                        },
                    ]);
                }]);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getReturnProductOrders(
        GetReturnProductOrderRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {
        $status = $formatedFilters->getStatus();
        $productCode = $formatedFilters->getProductColorCode();
        $languageCode = $formatedFilters->getLanguageCode();
        $branchId = $formatedFilters->getBranchId();
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();
        $perPage = $formatedFilters->getPerPage();

        return $this->model
            ->when($startDate, function ($query) use ($startDate) {
                return $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                return $query->whereDate('created_at', '<=', $endDate);
            })
            ->when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            })
            ->when($status, function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->when($productCode, function ($query) use ($productCode) {
                return $query->whereHas('returnProductColors.stockWithTrashed.productColor', function ($query) use ($productCode) {
                    $query->where('code', 'LIKE', "%$productCode%");
                });
            })
            ->with('returnProductColors', function ($query) use ($languageCode) {
                $query->with(['stockWithTrashed' => function ($query) use ($languageCode) {
                    $query->with([
                        'productColor' => function ($query) use ($languageCode) {
                            $query->withTrashed()->with([
                                'translations' => function ($query) use ($languageCode) {
                                    $query->when($languageCode, function ($query) use ($languageCode) {
                                        $query->whereHas('language', function ($query) use ($languageCode) {
                                            $query->where('locale', $languageCode);
                                        });
                                    });
                                },
                            ]);
                        },
                    ]);
                }]);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }
}
