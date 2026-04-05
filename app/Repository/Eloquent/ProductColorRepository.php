<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\StockTypeEnum;
use App\Formatters\Interfaces\GetArchivedProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;
use App\Formatters\Interfaces\ProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\ProductRequestFormaterInterface;
use App\Models\ProductColor;
use App\Repository\ProductColorRepositoryInterface;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;

final class ProductColorRepository extends BaseRepository implements ProductColorRepositoryInterface
{
    public function __construct(
        ProductColor $model
    ) {
        parent::__construct($model);
    }

    public function isCodeExists(string $uniqueCode): bool
    {
        return $this->model->where('code', $uniqueCode)->exists();
    }

    public function getSpecificColor(ProductRequestFormaterInterface $filters, Closure $query = null)
    {
        $userId = auth()->guard('api')->id() ?? null;
        $languageCode = $filters->getLanguageCode();
        $code = $filters->getCode();

        return $this->model
            ->where('code', $code)
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
                'promotionProducts' => $userId ? $query : [],
                'product' => function ($query) use ($languageCode) {
                    $query->with([
                        'translations' => function ($query) use ($languageCode) {
                            $query->when($languageCode, function ($query) use ($languageCode) {
                                $query->whereHas('language', function ($query) use ($languageCode) {
                                    $query->where('locale', $languageCode);
                                });
                            });
                        },
                    ]);
                },
                'stocks' => function ($query) {
                    $query->select('product_color_id', 'count')
                        ->where('type', StockTypeEnum::STORE->value);
                },
                'userProductColorAvailability' => function ($query) use ($userId) {
                    $query->when($userId, function ($query, $userId) {
                        $query->where('user_id', $userId);
                    });
                },
            ])
            ->first();
    }

    public function getProductsForAdmin(ProductFilterRequestFormatterInterface $formatedFilters): LengthAwarePaginator
    {
        $languageCode = $formatedFilters->getLanguageCode();
        $code = $formatedFilters->getCode();
        $brandId = $formatedFilters->getBrandId();
        $isBestseller = $formatedFilters->getIsBestseller();
        $isNewColor = $formatedFilters->getIsNewColor();
        $isNew = $formatedFilters->getIsNew();
        $isRestocked = $formatedFilters->getIsRestocked();
        $isOutOfStock = $formatedFilters->getIsOutOfStock();
        $isAvailable = $formatedFilters->getIsAvailable();
        $perPage = $formatedFilters->getPerPage();

        $query = $this->model->newQuery()->with([
            'translations' => function ($query) use ($languageCode) {
                $query->when($languageCode, function ($query) use ($languageCode) {
                    $query->whereHas('language', function ($query) use ($languageCode) {
                        $query->where('locale', $languageCode);
                    });
                });
            },
            'product' => function ($query) use ($languageCode) {
                $query->with([
                    'brand' => function ($query) use ($languageCode) {
                        $query->with([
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
            'stocks' => function ($query) {
                $query->select('product_color_id', 'count')
                    ->where('type', StockTypeEnum::STORE->value)
                    ->get();
            },
        ])
            ->when($brandId, function ($query) use ($brandId) {
                $query->whereHas('product', function ($query) use ($brandId) {
                    $query->where('brand_id', $brandId);
                });
            })
            ->when($code, function ($query) use ($code) {
                $query->whereHas('product', function ($query) use ($code) {
                    $query->where('id', 'LIKE', "%$code%");
                })->orWhere('code', 'LIKE', "%$code%");
            })
            ->when($isBestseller !== null, function ($query) use ($isBestseller) {
                $query->where('is_bestseller', $isBestseller);
            })
            ->when($isNewColor !== null, function ($query) use ($isNewColor) {
                $query->where('is_new_color', $isNewColor);
            })
            ->when($isNew !== null, function ($query) use ($isNew) {
                $query->where('is_new', $isNew);
            })
            ->when($isRestocked !== null, function ($query) use ($isRestocked) {
                $query->where('is_restocked', $isRestocked);
            })
            ->when($isOutOfStock !== null, function ($query) {
                $query->whereHas('stocks', function ($query) {
                    $query->where('type', StockTypeEnum::STORE->value)
                        ->where('count', 0);
                });
            })
            ->when($isAvailable !== null, function ($query) use ($isAvailable) {
                $query->where('is_available', $isAvailable);
            });

        return $query->orderByDesc('created_at')->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function archiveProductColor(array $productColorIds): int
    {
        return $this->model->whereIn('id', $productColorIds)->delete();
    }

    public function getArchivedProducts(
        GetArchivedProductFilterRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {
        $languageCode = $formatedFilters->getLanguageCode();
        $code = $formatedFilters->getCode();
        $name = $formatedFilters->getName();
        $brandId = $formatedFilters->getBrandId();
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();
        $perPage = $formatedFilters->getPerPage();

        $query = $this->model->newQuery()
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
                'product',
                'stocks' => function ($query) {
                    $query->select('product_color_id', 'count')
                        ->where('type', StockTypeEnum::STORE->value)
                        ->first();
                },
            ])
            ->when($brandId, function ($query) use ($brandId) {
                $query->whereHas('product', function ($query) use ($brandId) {
                    $query->where('brand_id', $brandId);
                });
            })
            ->when($code, function ($query) use ($code) {
                $query->whereHas('product', function ($query) use ($code) {
                    $query->where('id', 'LIKE', "%$code%");
                })->orWhere('code', 'LIKE', "%$code%");
            })
            ->when($name, function ($query) use ($name) {
                $query->whereHas('translations', function ($query) use ($name) {
                    $query->where('color_name', 'LIKE', "%$name%");
                });
            })
            ->when($startDate, function ($query) use ($startDate) {
                $query->whereDate('deleted_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->whereDate('deleted_at', '<=', $endDate);
            });

        return $query->onlyTrashed()->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function restoreProductColor(array $productColorIds): int
    {
        return $this->model->whereIn('id', $productColorIds)->restore();
    }

    public function deleteProductColor(array $productColorIds): int
    {
        return $this->model->whereIn('id', $productColorIds)->forceDelete();
    }

    public function getSelectedProductColorsForArchive(ProductFilterRequestFormatterInterface $formatedFilters): array
    {
        $code = $formatedFilters->getCode();
        $brandId = $formatedFilters->getBrandId();
        $isBestseller = $formatedFilters->getIsBestseller();
        $isNewColor = $formatedFilters->getIsNewColor();
        $isNew = $formatedFilters->getIsNew();
        $isRestocked = $formatedFilters->getIsRestocked();
        $isOutOfStock = $formatedFilters->getIsOutOfStock();
        $isAvailable = $formatedFilters->getIsAvailable();

        $query = $this->model->newQuery()
            ->when($brandId, function ($query) use ($brandId) {
                $query->whereHas('product', function ($query) use ($brandId) {
                    $query->where('brand_id', $brandId);
                });
            })
            ->when($code, function ($query) use ($code) {
                $query->whereHas('product', function ($query) use ($code) {
                    $query->where('id', 'LIKE', "%$code%");
                })->orWhere('code', 'LIKE', "%$code%");
            })
            ->when($isBestseller, function ($query) use ($isBestseller) {
                $query->where('is_bestseller', $isBestseller);
            })
            ->when($isNewColor, function ($query) use ($isNewColor) {
                $query->where('is_new_color', $isNewColor);
            })
            ->when($isNew, function ($query) use ($isNew) {
                $query->where('is_new', $isNew);
            })
            ->when($isRestocked, function ($query) use ($isRestocked) {
                $query->where('is_restocked', $isRestocked);
            })
            ->when($isOutOfStock, function ($query) {
                $query->where('stock_quantity', 0);
            })
            ->when($isAvailable, function ($query) use ($isAvailable) {
                $query->where('is_available', $isAvailable);
            });

        return $query->pluck('id')->toArray();
    }

    public function getArchivedProductsForAction(GetArchivedProductFilterRequestFormatterInterface $formatedFilters): array
    {
        $code = $formatedFilters->getCode();
        $name = $formatedFilters->getName();
        $brandId = $formatedFilters->getBrandId();
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();

        $query = $this->model->newQuery()
            ->when($brandId, function ($query) use ($brandId) {
                $query->whereHas('product', function ($query) use ($brandId) {
                    $query->where('brand_id', $brandId);
                });
            })
            ->when($code, function ($query) use ($code) {
                $query->whereHas('product', function ($query) use ($code) {
                    $query->where('id', 'LIKE', "%$code%");
                })->orWhere('code', 'LIKE', "%$code%");
            })
            ->when($name, function ($query) use ($name) {
                $query->whereHas('translations', function ($query) use ($name) {
                    $query->where('color_name', 'LIKE', "%$name%");
                });
            })
            ->when($startDate, function ($query) use ($startDate) {
                $query->whereDate('deleted_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->whereDate('deleted_at', '<=', $endDate);
            });

        return $query->onlyTrashed()->pluck('id')->toArray();
    }

    public function getForCreateProducts(string $languageCode, string $numberOrName)
    {
        return $this->model
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->whereHas('product', function ($query) use ($numberOrName) {
                $query->whereHas('translations', function ($query) use ($numberOrName) {
                    $query->where('name', 'LIKE', "%$numberOrName%");
                });

            })
            ->orWhere('code', 'LIKE', "%$numberOrName%")
            ->get();
    }

    public function getById(int $productColorId): object
    {
        return $this->model->withTrashed()->find($productColorId);
    }

    public function getProductsForUpdateOrderFromStock(
        int $userId,
        ?int $branchId,
        string $productCodeOrName,
        string $orderAvailabilityTypeField,
        int $stockType,
        string $languageCode,
        array $currentProducts,
    ): object {
        return $this->model->newQuery()
            ->with([
                'translations' => fn($translationQuery) => $translationQuery
                    ->whereHas('language', fn($translationQuery) => $translationQuery->where('locale', $languageCode)),

                'product.translations' => fn($languageCodeQuery) => $languageCodeQuery
                    ->whereHas('language', fn($languageCodeQuery) => $languageCodeQuery->where('locale', $languageCode)),

                'stocks' => fn($productColorIdQuery) => $productColorIdQuery
                    ->select('product_color_id', 'count')
                    ->where('type', $stockType)
                    ->when($branchId !== null, fn($branchIdQuery) => $branchIdQuery->where('user_id', $branchId)),

                'userProductColorAvailability' => fn($userProductColorAvailabilityQuery) => $userProductColorAvailabilityQuery->where('user_id', $userId),
            ])
            ->whereHas('stocks', fn($branchIdQuery) => $branchIdQuery
                    ->where('type', $stockType)
                    ->where('user_id', $branchId)
                    ->where('count', '>', 0))
            ->where($orderAvailabilityTypeField, '>', 0)
            ->where(function ($query) use ($productCodeOrName) {
                $query->where('code', 'LIKE', "%$productCodeOrName%")
                    ->orWhereHas('translations', fn($translationsQuery) =>
                        $translationsQuery->where('color_name', 'LIKE', "%$productCodeOrName%"))
                    ->orWhereHas('product', function ($productQuery) use ($productCodeOrName) {
                        $productQuery->whereHas('translations', function ($translationsQuery) use ($productCodeOrName) {
                            $translationsQuery->where('name', 'LIKE', "%$productCodeOrName%");
                        });
                });
            })
            ->whereNotIn('id', $currentProducts)
            ->get();
    }

    public function getProductsForStockAnalytics(
        GetStockAnalyticsRequestFormatterInterface $filters
    ): LengthAwarePaginator {
        $perPage = $filters->getPerPage();
        $query = $this->getStockAnalyticsQuery($filters, true);

        return $query->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getStockAnalyticsForExport(GetStockAnalyticsRequestFormatterInterface $filters): object {
        return $this->getStockAnalyticsQuery($filters)->get();
    }

    private function getStockAnalyticsQuery(GetStockAnalyticsRequestFormatterInterface $filters, $isForPagination = false)
    {
        $languageCode = $filters->getLanguageCode();
        $startDate = $filters->getStartDate();
        $endDate = $filters->getEndDate();
        $products = $filters->getProducts();
        $brands = $filters->getBrands();

        return $this->model->newQuery()
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
                'product' => function ($query) use ($languageCode) {
                    $query->with([
                        'brand' => function ($query) use ($languageCode) {
                            $query->with([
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
                'orderProductColorLog' => function ($query) use ($startDate, $endDate, $isForPagination) {
                    $query->when($startDate, function ($query) use ($startDate) {
                        $query->whereDate('created_at', '>=', $startDate);
                    });
                    $query->when($endDate, function ($query) use ($endDate) {
                        $query->whereDate('created_at', '<=', $endDate);
                    });
                },
            ])
            ->when($products, function ($query) use ($products) {
                $query->whereIn('id', $products);
            })
            ->when($brands, function ($query) use ($brands) {
                $query->whereHas('product', function ($query) use ($brands) {
                    $query->whereIn('brand_id', $brands);
                });
            })
            ->orderByDesc('created_at');
    }

    public function getProductsForStockAnalyticsFilter(string $languageCode): object
    {
        return $this->model
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->get();
    }

    public function getStockAnalyticsWithCurrency(
        GetStockAnalyticsRequestFormatterInterface $filters
    ): LengthAwarePaginator {
        $perPage = $filters->getPerPage();
        $query = $this->getStockAnalyticsQuery($filters, true);

        return $query->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function findByCodeWithTrashed(string $code): object
    {
        return $this->model->withTrashed()->where('code', $code)->first();
    }

    public function searchProductsForPromotion(
        string $productCodeOrName,
        string $languageCode,
    ): object {
        return $this->model->newQuery()
            ->with([
                'translations' => fn($translationQuery) => $translationQuery
                    ->whereHas('language', fn($q) => $q->where('locale', $languageCode)),

                'product.translations' => fn($q) => $q
                    ->whereHas('language', fn($q) => $q->where('locale', $languageCode)),

                'stocks' => fn($q) => $q
                    ->select('product_color_id', 'count')
                    ->where('type', StockTypeEnum::STORE->value),
            ])
            ->whereHas('stocks', function($q) {
                return $q->where('type', StockTypeEnum::STORE->value)->where('count', '>', 0);
            })
            ->where(function ($query) use ($productCodeOrName) {
                $query->where('code', 'LIKE', "%$productCodeOrName%")
                    ->orWhereHas('translations', fn($tq) =>
                    $tq->where('color_name', 'LIKE', "%$productCodeOrName%"))
                    ->orWhereHas('product', function ($pq) use ($productCodeOrName) {
                        $pq->whereHas('translations', function ($tq) use ($productCodeOrName) {
                            $tq->where('name', 'LIKE', "%$productCodeOrName%");
                        });
                    });
            })
            ->get();
    }

    public function getProductsForPromotion(int $productColorId): object
    {
        return $this->find($productColorId, true)->product;
    }
}
