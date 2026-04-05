<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\PromotionAccessEnum;
use App\Enums\PromotionOwnerTypeEnum;
use App\Enums\RoleEnum;
use App\Enums\StockTypeEnum;
use App\Exceptions\DatabaseException;
use App\Formatters\Interfaces\GetAllProductsForBranchRequestFormatterInterface;
use App\Formatters\Interfaces\ProductRequestFormaterInterface;
use App\Models\Product;
use App\Repository\ProductRepositoryInterface;
use Exception;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class ProductRepository extends BaseRepository implements ProductRepositoryInterface
{
    public function __construct(
        Product $model
    ) {
        parent::__construct($model);
    }

    public function filterProducts(ProductRequestFormaterInterface $filters)
    {
        $languageCode = $filters->getLanguageCode();
        $brandIds = $filters->getBrand();
        $categoryIds = $filters->getCategory();
        $searchTerm = $filters->getSearch();
        $orderFilters = $filters->getOrder();
        $promotionFilter = $filters->getIsSelectPromotion();
        $isFirstPromotion = $filters->getIsFirstPromotion();

        $user = auth()->guard('api')->user();
        $query = $this->model
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
                'colors' => function ($query) use ($user, $languageCode, $promotionFilter) {
                    $query->where('is_available', true)
                        ->when($promotionFilter, function ($query) use ($user) {
                            $query->whereHas('promotionProducts',
                            $this->getPromotionForProducts($user)
                        );
                            })
                        ->with([
                            'stocks' => function ($query) {
                                $query->select('product_color_id', 'count')
                                    ->where('type', StockTypeEnum::STORE->value);
                            },
                            'translations' => function ($query) use ($languageCode) {
                                $query->when($languageCode, function ($query) use ($languageCode) {
                                    $query->whereHas('language', function ($query) use ($languageCode) {
                                        $query->where('locale', $languageCode);
                                    });
                                });
                            },
                            'promotionProducts' => $user ? $this->getPromotionForProducts($user) : [],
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
                        ])->orderBy('is_priority_color', 'DESC');
                },
            ])
            ->when($isFirstPromotion, function ($query) use ($user) {
                $query->withCount([
                    'colors as has_promotion_count' => function ($q) use ($user) {
                        $q->whereHas(
                            'promotionProducts',
                            $this->getPromotionForProducts($user)
                        );
                    }
                ]);
            })
            ->whereHas('colors', function ($query) {
                $query->where('is_available', true);
            })
            ->whereHas('brand', function ($query) {
                $query->where('is_active', true);
            })
            ->when($promotionFilter, function ($query) use ($user) {
                $query->whereHas(
                    'colors.promotionProducts',
                    $this->getPromotionForProducts($user)
                );
            })
            ->when($brandIds, function ($query) use ($brandIds) {
                $query->whereIn('brand_id', $brandIds);
            })
            ->when($categoryIds, function ($query) use ($categoryIds) {
                $query->whereHas('productCategories', function ($query) use ($categoryIds) {
                    $query->whereIn('product_category_id', $categoryIds);
                });
            })
            ->when($searchTerm, function ($query) use ($searchTerm) {
                $query->where(function ($query) use ($searchTerm) {
                    $query
                        ->orWhereHas('colors', function ($query) use ($searchTerm) {
                            $query
                                ->where('color_code', 'like', '%' . $searchTerm . '%')
                                ->orWhere('code', 'like', '%' . $searchTerm . '%')
                                ->orWhereHas('translations', function ($query) use ($searchTerm) {
                                    $query->where('color_name', 'like', '%' . $searchTerm . '%');
                                });
                        })
                        ->orWhereHas('translations', function ($subQuery) use ($searchTerm) {
                            $subQuery->where('name', 'like', '%' . $searchTerm . '%');
                        });
                });
            })
            ->when($orderFilters, function ($query) use ($orderFilters) {
                foreach ($orderFilters as $orderFilter) {
                    $query->orderBy($orderFilter['column'], $orderFilter['dir']);
                }
            });
        return $query->when($isFirstPromotion, function ($query) {
                    $query->orderByDesc('has_promotion_count');
                })
                ->orderByDesc('created_at')
                ->paginate($filters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }

    public function getSingleProduct(string $productSlug, ProductRequestFormaterInterface $filters)
    {
        $languageCode = $filters->getLanguageCode();
        $code = $filters->getCode();

        $query = $this->model->where('slug', $productSlug)
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
                'colors' => function ($query) use ($languageCode, $code) {
                    $query->where('is_available', true)
                        ->when($code, function ($query) use ($code) {
                            $query->where('code', '!=', $code);
                        })
                        ->with([
                            'stocks' => function ($query) {
                                $query->select('product_color_id', 'count')
                                    ->where('type', StockTypeEnum::STORE->value);
                            },
                            'translations' => function ($query) use ($languageCode) {
                                $query->when($languageCode, function ($query) use ($languageCode) {
                                    $query->whereHas('language', function ($query) use ($languageCode) {
                                        $query->where('locale', $languageCode);
                                    });
                                });
                            },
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
                        ])->orderBy('is_priority_color', 'DESC');
                },
                'relatedProducts' => function ($query) {
                    $query->with([
                        'stocks' => function ($query) {
                            $query->select('product_color_id', 'count')
                                ->where('type', StockTypeEnum::STORE->value);
                        },
                    ]);
                },
            ]);

        return $query->first();
    }

    public function forceDeleteProduct(Product $product): void
    {
        try {
            DB::beginTransaction();
            $product->forceDelete();
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw new DatabaseException($e->getMessage(), $e->getCode(), $e);
        }
    }

    public function getProductsForPreview(array $productIds): object
    {
        return $this->model
            ->whereIn('id', $productIds)
            ->with([
                'colors' => function ($query) {
                    $query->orderBy('is_priority_color', 'DESC');
                },
                'colors.stocks' => function ($query) {
                    $query->select('id', 'product_color_id', 'count')
                        ->where('type', StockTypeEnum::STORE->value);
                },
            ])
            ->get();
    }

    public function getAllProductsForBranchOrder(
        GetAllProductsForBranchRequestFormatterInterface $formattedFilters,
        int $branchId
    ): LengthAwarePaginator {
        $productNameOrCode = $formattedFilters->getProductNameOrCode();
        $brand = $formattedFilters->getBrand();
        $languageCode = $formattedFilters->getLanguageCode();
        $branchStockType = $formattedFilters->getBranchStockType();
        $category = $formattedFilters->getCategory();
        $perPage = $formattedFilters->getPerPage();

        return $this->model->newQuery()
            ->with([
                'colors' => function ($query) use ($languageCode, $branchStockType, $branchId) {
                    $query->whereHas('stocks', function ($query) use ($branchId, $branchStockType) {
                        $query->where('user_id', $branchId)
                            ->where('branch_stock_type', $branchStockType)
                            ->where('count', '>', 0);
                    })->with([
                        'stocks' => function ($query) use ($branchId, $branchStockType) {
                            $query->select('product_color_id', 'count')
                                ->where('user_id', $branchId)
                                ->where('branch_stock_type', $branchStockType);
                        },
                        'translations' => function ($query) use ($languageCode) {
                            $query->when($languageCode, function ($query) use ($languageCode) {
                                $query->whereHas('language', function ($query) use ($languageCode) {
                                    $query->where('locale', $languageCode);
                                });
                            });
                        },
                    ]);
                },
            ])
            ->whereHas('colors.stocks', function ($query) use ($branchStockType, $branchId) {
                $query->select('product_color_id', 'count')
                    ->where('user_id', $branchId)
                    ->where('branch_stock_type', $branchStockType)
                    ->where('count', '>', 0);
            })
            ->when($category, function ($query) use ($category) {
                $query->whereHas('productCategories', function ($query) use ($category) {
                    $query->whereIn('product_category_id', $category);
                });
            })
            ->when($brand, function ($query) use ($brand) {
                $query->whereIn('brand_id', $brand);
            })
            ->when($productNameOrCode, function ($query) use ($productNameOrCode) {
                $query->where(function ($query) use ($productNameOrCode) {
                    $query
                        ->orWhereHas('colors', function ($query) use ($productNameOrCode) {
                            $query
                                ->where('color_code', 'like', '%' . $productNameOrCode . '%')
                                ->orWhere('code', 'like', '%' . $productNameOrCode . '%')
                                ->orWhereHas('translations', function ($query) use ($productNameOrCode) {
                                    $query->where('color_name', 'like', '%' . $productNameOrCode . '%');
                                });
                        })
                        ->orWhereHas('translations', function ($subQuery) use ($productNameOrCode) {
                            $subQuery->where('name', 'like', '%' . $productNameOrCode . '%');
                        });
                });
            })
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getPromotionForProducts(object $user): callable
    {
        return function (BuilderContract $query) use ($user): BuilderContract {
            $this->joinToPromotion($query);
            $this->joinPromotionCountryRegion($query);
            $this->joinUserHistory($query, $user->id);
            $this->filterActivePromotion($query);
            if(!$user->hasRole(RoleEnum::SUPER_ADMIN->value)) {
                $this->filterBranchScope($query);
                $this->filterPromotionDateRange($query);
                $this->filterAccessToPromotion($query, $user);
                $this->filterCountryRegion($query, $user?->settings->local_country_id);
                $this->filterPVRange($query);
            }
            $this->selectFields($query);

            return $query;
        };
    }

    public function joinToPromotion(BuilderContract $query): BuilderContract
    {
        return $query->join('promotions as p', 'promotion_products.promotion_id', '=', 'p.id')->whereNull('p.deleted_at');
    }

    public function filterActivePromotion(BuilderContract $query): BuilderContract
    {
        return $query->where('p.is_active', '=', true);
    }

    public function filterPromotionDateRange(BuilderContract $query): BuilderContract
    {
        return $query->whereDate('p.start_date', '<=', now())
                     ->whereDate('p.end_date', '>=', now());
    }

    public function filterBranchScope(BuilderContract $query): BuilderContract
    {
        return $query->whereIn('p.branch_scope', [PromotionOwnerTypeEnum::ALL->value, PromotionOwnerTypeEnum::ONLINE_ONLY->value]);
    }

    public function joinUserHistory(BuilderContract $query, int $userId): BuilderContract
    {
        return $query->leftJoin('histories as h', function ($join) use ($userId) {
            $join->on('p.period_id', '=', 'h.period_id')
                ->where('h.user_id', $userId)
                ->whereRaw(
                    'h.id = (
                    SELECT MIN(id)
                    FROM histories
                    WHERE user_id = ?
                      AND period_id = p.period_id
                )',
                    [$userId]
                );
        });
    }

    public function filterAccessToPromotion(BuilderContract $query, object $user): BuilderContract
    {
        if (!$user->is_priority) {
            $query->where(function ($q) {
                $q->whereJsonDoesntContain(
                    'p.access_to_promotion',
                    PromotionAccessEnum::PRIORITY_USER_ID->value
                );
            });
        }
        return $query->where(function($q) use ($user){
            $q->whereJsonContains('p.access_to_promotion', PromotionAccessEnum::ALL->value)
                ->orWhereJsonContains('p.access_to_promotion', PromotionAccessEnum::ALL_RANKS->value)
            ->orWhereJsonContains('p.access_to_promotion', $user->rank_id);
        });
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
        return $query->where(function ($q) {
            $q->whereNull('p.period_id')
                ->orWhere(function ($q2) {
                    $q2->whereColumn('h.point', '>=', 'p.from_pv')
                        ->whereColumn('h.point', '<=', 'p.to_pv');
                });
        });
    }

    public function selectFields(BuilderContract $query): BuilderContract
    {
        return $query
            ->select('promotion_products.*', 'p.end_date', 'p.type')
            ->orderBy('p.priority', 'asc');
    }
}
