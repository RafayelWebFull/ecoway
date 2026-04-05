<?php

namespace App\Repository\Eloquent;

use App\Enums\StockLoadingStatusEnum;
use App\Enums\StockTypeEnum;
use App\Formatters\Interfaces\GeneralStockTransactionRequestFormatterInterface;
use App\Models\ProductStockTransaction;
use App\Repository\ProductStockTransactionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class ProductStockTransactionRepository extends BaseRepository implements ProductStockTransactionRepositoryInterface
{
    public function __construct(
        ProductStockTransaction $model
    ) {
        parent::__construct($model);
    }

    public function getGeneralStockTransactions(
        GeneralStockTransactionRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {
        $languageId = $formatedFilters->getLanguageCode();
        $perPage = $formatedFilters->getPerPage();

        $query = $this->getWith($languageId, $formatedFilters);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    private function getGeneralStockTransactionsFilterQuery(
        GeneralStockTransactionRequestFormatterInterface $formatedFilters,
        $query
    ) {
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();
        $brandId = $formatedFilters->getBrandId();
        $code = $formatedFilters->getCode();
        $state = $formatedFilters->getState();

        $query
            ->when($startDate, function ($query) use ($startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            })
            ->when($brandId, function ($query) use ($brandId) {
                $query->whereHas('productColor', function ($query) use ($brandId) {
                    $query->whereHas('product', function ($query) use ($brandId) {
                        $query->where('brand_id', $brandId);
                    });
                });
            })
            ->when($code, function ($query) use ($code) {
                $query->whereHas('productColor', function ($query) use ($code) {
                    $query->where('code', 'LIKE', "%$code%");
                });
            })
            ->when($state === StockLoadingStatusEnum::LOAD->value, function ($query) {
                $query->whereHas('stockIdTo', function ($query) {
                    $query->where('type', StockTypeEnum::GENERAL->value);
                });
            })
            ->when($state === StockLoadingStatusEnum::UNLOAD->value, function ($query) {
                $query->whereHas('stockIdFrom', function ($query) {
                    $query->where('type', StockTypeEnum::GENERAL->value);
                });
            });

        return $query;
    }

    public function getGeneralStockTransactionsForExport(
        GeneralStockTransactionRequestFormatterInterface $formattedFilters
    ): object {
        $languageId = $formattedFilters->getLanguageCode();
        $query = $this->getWith($languageId, $formattedFilters);

        return $query->orderByDesc('created_at')->get();
    }

    public function getWith(string $languageCode, GeneralStockTransactionRequestFormatterInterface $formattedFilters): mixed
    {
        $query = $this->model->newQuery()
            ->with([
                'productColor' => function ($query) use ($languageCode) {
                    $query->withTrashed()->with([
                        'product.brand.translations' => function ($query) use ($languageCode) {
                            if ($languageCode) {
                                $query->whereHas('language', function ($query) use ($languageCode) {
                                    $query->where('locale', $languageCode);
                                });
                            }
                        },
                        'translations' => function ($query) use ($languageCode) {
                            if ($languageCode) {
                                $query->whereHas('language', function ($query) use ($languageCode) {
                                    $query->where('locale', $languageCode);
                                });
                            }
                        },
                    ]);
                },
                'stockIdFrom' => function ($query) {
                    $query->withTrashed();
                },
                'stockIdTo' => function ($query) {
                    $query->withTrashed();
                },
            ]);

        return $this->getGeneralStockTransactionsFilterQuery($formattedFilters, $query);
    }
}
