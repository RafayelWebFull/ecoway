<?php

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\GetStockOrderRequestFormatterInterface;
use App\Models\StockOrder;
use App\Repository\StockOrderRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class StockOrderRepository extends BaseRepository implements StockOrderRepositoryInterface
{
    public function __construct(
        StockOrder $model
    ) {
        parent::__construct($model);
    }

    public function getStockOrders(
        GetStockOrderRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {

        $perPage = $formatedFilters->getPerPage();

        $query = $this->getStockOrdersQuery($formatedFilters);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    private function getStockOrdersQuery(GetStockOrderRequestFormatterInterface $formatedFilters): object
    {
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();
        $code = $formatedFilters->getCode();
        $orderNumber = $formatedFilters->getOrderNumber();
        $status = $formatedFilters->getStatus();
        $userId = $formatedFilters->getUserId();

        return $this->model->newQuery()
            ->with(['user', 'stockOrderProductColors'])
            ->when($orderNumber, function ($query) use ($orderNumber) {
                $query->where('id', $orderNumber);
            })
            ->when($startDate, function ($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->where('created_at', '<=', $endDate);
            })
            ->when($code, function ($query) use ($code) {
                $query->whereHas('stockOrderProductColors', function ($query) use ($code) {
                    $query->whereHas('stock', function ($query) use ($code) {
                        $query->whereHas('productColor', function ($query) use ($code) {
                            $query->where('code', 'LIKE', '%'.$code.'%');
                        });
                    });
                });
            })
            ->when($userId, function ($query) use ($userId) {
                $query->whereHas('user', function ($query) use ($userId) {
                    $query->where('id', $userId);
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            });
    }

    public function getStockOrdersForExport(GetStockOrderRequestFormatterInterface $formatedFilters): object
    {
        $query = $this->getStockOrdersQuery($formatedFilters);

        return $query->orderByDesc('created_at')->get();
    }

    public function getSingleStockOrder(int $stockOrderId, ?string $languageCode): object
    {
        return $this->model->newQuery()
            ->withTrashed()->with([
                'user',
                'stockOrderProductColors.stock' => function ($query) use ($languageCode) {
                    $query->withTrashed()->with(['productColor' => function ($query) use ($languageCode) {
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
                },
            ])
            ->find($stockOrderId);
    }

    public function getStockOrderProductColor(int $stockId): object
    {
        return $this->model
            ->with([
                'stockOrderProductColors' => function ($query) use ($stockId) {
                    $query->where('stock_id', $stockId);
                },
            ])
            ->first();
    }
}
