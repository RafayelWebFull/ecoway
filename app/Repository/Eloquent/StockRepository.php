<?php

namespace App\Repository\Eloquent;

use App\Enums\BranchStockTypeEnum;
use App\Enums\StockTypeEnum;
use App\Formatters\Interfaces\GetBranchStockBalanceRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductFromBranchStockRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductsFromGeneralRequestFormatterInterface;
use App\Models\Stock;
use App\Models\User;
use App\Repository\StockRepositoryInterface;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class StockRepository extends BaseRepository implements StockRepositoryInterface
{
    public function __construct(
        Stock $model
    ) {
        parent::__construct($model);
    }

    public function getProductsFromGeneral(
        GetProductsFromGeneralRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {
        $languageCode = $formatedFilters->getLanguageCode();
        $brandId = $formatedFilters->getBrandId();
        $name = $formatedFilters->getName();
        $code = $formatedFilters->getCode();
        $perPage = $formatedFilters->getPerPage();

        $query = $this->model->newQuery()
            ->select('stocks.*')
            ->selectRaw('
            (SELECT SUM(count) FROM stocks AS service_stocks WHERE service_stocks.product_color_id = stocks.product_color_id AND service_stocks.type = ?) AS service_count,
            (SELECT SUM(count) FROM stocks AS defect_stocks WHERE defect_stocks.product_color_id = stocks.product_color_id AND defect_stocks.type = ?) AS defect_count',
                [StockTypeEnum::SERVICE->value, StockTypeEnum::DEFECT->value]
            )
            ->where('type', StockTypeEnum::GENERAL->value)
            ->with(['productColor' => function ($query) use ($languageCode) {
                $query->with([
                    'product' => function ($query) use ($languageCode) {
                        $query->with(['brand' => function ($query) use ($languageCode) {
                            $query->with([
                                'translations' => function ($query) use ($languageCode) {
                                    $query->when($languageCode, function ($query) use ($languageCode) {
                                        $query->whereHas('language', function ($query) use ($languageCode) {
                                            $query->where('locale', $languageCode);
                                        });
                                    });
                                },
                            ]);
                        }]);
                    },
                    'translations' => function ($query) use ($languageCode) {
                        $query->when($languageCode, function ($query) use ($languageCode) {
                            $query->whereHas('language', function ($query) use ($languageCode) {
                                $query->where('locale', $languageCode);
                            });
                        });
                    },
                ]);
            }])
            ->whereHas('productColor', function ($query) {
                $query->whereNull('deleted_at');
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
            ->when($name, function ($query) use ($name) {
                $query->whereHas('productColor.product', function ($query) use ($name) {
                    $query->whereHas('translations', function ($query) use ($name) {
                        $query->where('name', 'LIKE', "%$name%");
                    });
                });
            });

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getProductsForStockOrder(string $languageCode, string $numberOrName): object
    {
        return $this->model->newQuery()
            ->where('type', StockTypeEnum::GENERAL->value)
            ->where('count', '>', 0)
            ->whereHas('productColor', function ($query) use ($numberOrName) {
                $query->where('code', 'LIKE', "%$numberOrName%")
                    ->orWhereHas('translations', function ($query) use ($numberOrName) {
                        $query->where('color_name', 'LIKE', "%$numberOrName%");
                    });
            })
            ->orderByDesc('created_at')
            ->get();
    }

    public function restoreProductColorStock(array $productColorIds): int
    {
        return $this->model->whereIn('product_color_id', $productColorIds)->restore();
    }

    public function getProductsForBranchOrder(int $branchId, string $languageCode, string $numberOrName, int $branchStockType, User $orderUser): object
    {
        return $this->model->newQuery()
            ->with(['productColor' => function ($query) use ($languageCode, $orderUser, $branchId) {
                $query->with([
                    'translations' => function ($query) use ($languageCode) {
                        $query->when($languageCode, function ($query) use ($languageCode) {
                            $query->whereHas('language', function ($query) use ($languageCode) {
                                $query->where('locale', $languageCode);
                            });
                        });
                    },
                    'promotionProducts' => $this->getPromotionForProducts($branchId, $orderUser)
                ]);
            }])
            ->where('user_id', $branchId)
            ->where('branch_stock_type', $branchStockType)
            ->where('count', '>', 0)
            ->whereHas('productColor', function ($query) use ($numberOrName) {
                $query->where('code', 'LIKE', "%$numberOrName%")
                    ->orWhereHas('translations', function ($query) use ($numberOrName) {
                        $query->where('color_name', 'LIKE', "%$numberOrName%");
                    });
            })
            ->orderByDesc('created_at')
            ->get();
    }

    public function getBranchStockBalances(
        GetBranchStockBalanceRequestFormatterInterface $formatedFilters,
        int $branchId,
    ): LengthAwarePaginator {
        $perPage = $formatedFilters->getPerPage();

        $query = $this->getBranchStockBalancesQuery($formatedFilters, $branchId);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    private function getBranchStockBalancesQuery(
        GetBranchStockBalanceRequestFormatterInterface $formatedFilters,
        int $branchId,
    ): object {
        $productColorCode = $formatedFilters->getProductColorCode();
        $productColorName = $formatedFilters->getProductColorName();
        $brandId = $formatedFilters->getBrandId();
        $languageCode = $formatedFilters->getLanguageCode();

        return $this->model->newQuery()
            ->select([
                'product_color_id',
                DB::raw('SUM(CASE WHEN branch_stock_type = '.BranchStockTypeEnum::MAIN->value.' THEN count ELSE 0 END) as main_stock'),
                DB::raw('SUM(CASE WHEN branch_stock_type = '.BranchStockTypeEnum::PICKUP->value.' THEN count ELSE 0 END) as pickup_stock'),
                DB::raw('SUM(count) as total_stock'),
            ])
            ->when($branchId === -1, function ($query) {
                $query->where('type', StockTypeEnum::STORE->value)
                    ->whereNull('user_id');
            }, function ($query) use ($branchId) {
                $query->where('type', StockTypeEnum::BRANCH->value)
                    ->where('user_id', $branchId);
            })
            ->with(['productColor' => function ($query) use ($languageCode) {
                $query->with([
                    'product' => function ($query) use ($languageCode) {
                        $query->with(['brand' => function ($query) use ($languageCode) {
                            $query->with([
                                'translations' => function ($query) use ($languageCode) {
                                    $query->when($languageCode, function ($query) use ($languageCode) {
                                        $query->whereHas('language', function ($query) use ($languageCode) {
                                            $query->where('locale', $languageCode);
                                        });
                                    });
                                },
                            ]);
                        }]);
                    },
                    'translations' => function ($query) use ($languageCode) {
                        $query->when($languageCode, function ($query) use ($languageCode) {
                            $query->whereHas('language', function ($query) use ($languageCode) {
                                $query->where('locale', $languageCode);
                            });
                        });
                    },
                ]);
            }])
            ->when($brandId, function ($query) use ($brandId) {
                $query->whereHas('productColor', function ($query) use ($brandId) {
                    $query->whereHas('product', function ($query) use ($brandId) {
                        $query->where('brand_id', $brandId);
                    });
                });
            })
            ->when($productColorCode, function ($query) use ($productColorCode) {
                $query->whereHas('productColor', function ($query) use ($productColorCode) {
                    $query->where('code', 'LIKE', "%$productColorCode%");
                });
            })
            ->when($productColorName, function ($query) use ($productColorName) {
                $query->whereHas('productColor', function ($query) use ($productColorName) {
                    $query->whereHas('translations', function ($query) use ($productColorName) {
                        $query->where('color_name', 'LIKE', "%$productColorName%");
                    });
                });
            })
            ->groupBy('product_color_id');
    }

    public function getBranchStockBalancesForExport(
        GetBranchStockBalanceRequestFormatterInterface $formattedFilters,
        int $branchId
    ): object {
        $query = $this->getBranchStockBalancesQuery($formattedFilters, $branchId);

        return $query->orderByDesc('updated_at')->get();
    }

    public function getProductsFromBranchStock(
        GetProductFromBranchStockRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator {
        $perPage = $formattedFilters->getPerPage();
        $query = $this->getProductsFromBranchStockQuery($formattedFilters);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    private function getProductsFromBranchStockQuery(
        GetProductFromBranchStockRequestFormatterInterface $formattedFilters
    ) {
        $branchId = $formattedFilters->getBranchId();
        $brandId = $formattedFilters->getBrandId();
        $productColorCode = $formattedFilters->getProductColorCode();
        $productColorName = $formattedFilters->getProductColorName();
        $languageCode = $formattedFilters->getLanguageCode();

        return $this->model->newQuery()
            ->select([
                'product_color_id',
                DB::raw('SUM(CASE
              WHEN type = '.StockTypeEnum::STORE->value.'

              THEN `count`
              ELSE 0
          END) as store_stock'),
                DB::raw('SUM(CASE WHEN branch_stock_type = '.BranchStockTypeEnum::MAIN->value.' THEN `count` ELSE 0 END) as main_stock'),
                DB::raw('SUM(CASE WHEN branch_stock_type = '.BranchStockTypeEnum::PICKUP->value.' THEN `count` ELSE 0 END) as pickup_stock'),
                DB::raw('SUM(`count`) as total_stock'),
            ])
            ->whereHas('productColor')
            ->with(['productColor' => function ($query) use ($languageCode) {
                $query->with([
                    'product' => function ($query) use ($languageCode) {
                        $query->with(['brand' => function ($query) use ($languageCode) {
                            $query->with([
                                'translations' => function ($query) use ($languageCode) {
                                    $query->when($languageCode, function ($query) use ($languageCode) {
                                        $query->whereHas('language', function ($query) use ($languageCode) {
                                            $query->where('locale', $languageCode);
                                        });
                                    });
                                },
                            ]);
                        }]);
                    },
                    'translations' => function ($query) use ($languageCode) {
                        $query->when($languageCode, function ($query) use ($languageCode) {
                            $query->whereHas('language', function ($query) use ($languageCode) {
                                $query->where('locale', $languageCode);
                            });
                        });
                    },
                ]);
            }])
            ->when($branchId, function ($query) use ($branchId) {
                if ((int) $branchId === -1){
                    $query->where('type', StockTypeEnum::STORE->value);
                } else {
                    $query->where('type', StockTypeEnum::BRANCH->value)
                        ->where('user_id', $branchId);
                }
            })
            ->when($brandId, function ($query) use ($brandId) {
                $query->whereHas('productColor', function ($query) use ($brandId) {
                    $query->whereHas('product', function ($query) use ($brandId) {
                        $query->where('brand_id', $brandId);
                    });
                });
            })
            ->when($productColorCode, function ($query) use ($productColorCode) {
                $query->whereHas('productColor', function ($query) use ($productColorCode) {
                    $query->where('code', 'LIKE', "%$productColorCode%");
                });
            })
            ->when($productColorName, function ($query) use ($productColorName) {
                $query->whereHas('productColor', function ($query) use ($productColorName) {
                    $query->whereHas('translations', function ($query) use ($productColorName) {
                        $query->where('color_name', 'LIKE', "%$productColorName%");
                    });
                });
            })
            ->groupBy('product_color_id');
    }

    public function getProductsFromBranchStockForExport(
        GetProductFromBranchStockRequestFormatterInterface $formattedFilters
    ): object {
        $query = $this->getProductsFromBranchStockQuery($formattedFilters);

        return $query->orderByDesc('updated_at')->get();
    }

    public function getPromotionForProducts(int $branchId, object $user): callable
    {
        return function (BuilderContract $query) use ($branchId, $user): BuilderContract {
            $this->joinToPromotion($query);
            $this->filterActivePromotion($query);
            $this->joinToPromotionBranches($query);
            $this->filterBranchScope($query, $branchId);
            $this->joinUserHistory($query, $user->id);
            $this->filterAccessToPromotion($query, $user->rank_id);
            $this->joinPromotionCountryRegion($query);
            $this->filterCountryRegion($query, $user->settings->local_country_id);
            $this->filterPVRange($query);
            $this->selectFields($query);

            return $query;
        };
    }

    public function joinToPromotion(BuilderContract $query): BuilderContract
    {
        return $query->join('promotions as p', 'promotion_products.promotion_id', '=', 'p.id')->whereNull('p.deleted_at');
    }

    public function joinToPromotionBranches(BuilderContract $query): BuilderContract
    {
        return $query->join('promotion_branches as pb', 'promotion_products.promotion_id', '=', 'pb.promotion_id');
    }

    public function filterActivePromotion(BuilderContract $query): BuilderContract
    {
        return $query->where('p.is_active', '=', true)
            ->whereDate('p.start_date', '<=', now())
            ->whereDate('p.end_date', '>=', now());
    }

    public function filterBranchScope(BuilderContract $query, int $branchId): BuilderContract
    {
        return $query->where('pb.branch_id', $branchId);
    }

    public function joinUserHistory(BuilderContract $query, int $userId): BuilderContract
    {
        return $query->join('histories as h', function ($join) use ($userId) {
            $join->on('p.period_id', '=', 'h.period_id')
                ->where('h.user_id', $userId)
                ->whereRaw(
                    'h.id = (SELECT MIN(id) FROM histories WHERE user_id = ? AND period_id = p.period_id)',
                    [$userId]
                );
        });
    }

    public function filterAccessToPromotion(BuilderContract $query, int $rankId): BuilderContract
    {
        return $query->whereJsonContains('p.access_to_promotion', $rankId);
    }

    public function joinPromotionCountryRegion(BuilderContract $query): BuilderContract
    {
        return $query->join('promotion_country_regions as pc', 'p.id', '=', 'pc.promotion_id');
    }

    public function filterCountryRegion(BuilderContract $query, int $localCountry): BuilderContract
    {
        return $query->where('pc.country_id', $localCountry);
    }

    public function filterPVRange(BuilderContract $query): BuilderContract
    {
        return $query->whereColumn('h.point', '>=', 'p.from_pv')
            ->whereColumn('h.point', '<=', 'p.to_pv');
    }

    public function selectFields(BuilderContract $query): BuilderContract
    {
        return $query->select('promotion_products.*', 'p.end_date', 'p.type')
                     ->orderBy('p.priority', 'asc');
    }

    public function findSelectedStock(int $type, int $productColorId, int $userId = null): object
    {
        return $this->model->where('product_color_id', $productColorId)
            ->when(!$userId, function ($query) use ($type) {
                $query->where('type', $type);
            }, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })->first();
    }
}
