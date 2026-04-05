<?php

namespace App\Repository\Eloquent;

use App\Enums\PromotionAccessEnum;
use App\Enums\PromotionOwnerTypeEnum;
use App\Enums\PromotionTypeEnum;
use App\Enums\RoleEnum;
use App\Enums\StockTypeEnum;
use App\Models\Promotion;
use App\Repository\PromotionRepositoryInterface;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Formatters\Interfaces\PromotionFilterRequestFormatterInterface;

final class PromotionRepository extends BaseRepository implements PromotionRepositoryInterface
{

    public function __construct(
        Promotion $model
    )
    {
        parent::__construct($model);
    }

    public function getAll()
    {
        return $this->model->with(['groups.items.product', 'branches.branch', 'triggers', 'actions', 'combinationRules'])
            ->latest()
            ->get();
    }

    public function getById(int $id): ?Promotion
    {
        return $this->model->with(['groups.items.product', 'branches.branch', 'triggers', 'actions', 'combinationRules'])
            ->find($id);
    }

    public function getUpdatedPromotion(int $id, array $data): ?Promotion
    {
        $promotion = $this->model->findOrFail($id);
        $promotion->update($data);

        return $promotion;
    }

    public function filterPromotions(PromotionFilterRequestFormatterInterface $filters, $languageCode): LengthAwarePaginator
    {
        $query = $this->model->with([
            'products' => function ($query) use ($languageCode) {
                $query->with(['productColor' => function ($query) use ($languageCode) {
                    $query->withTrashed()->with([
                        'translations' => function ($query) use ($languageCode) {
                            $query->when($languageCode, function ($query) use ($languageCode) {
                                $query->whereHas('language', function ($query) use ($languageCode) {
                                    $query->where('locale', $languageCode);
                                });
                            });
                        },
                    ]);
                }]);
            }])
            ->when($filters->getType(), function ($q) use ($filters) {
                $q->where('type', $filters->getType());
            })
            ->when($filters->getStartDate(), function ($q) use ($filters) {
                $q->whereDate('start_date', '>=', $filters->getStartDate());
            })
            ->when($filters->getEndDate(), function ($q) use ($filters) {
                $q->whereDate('end_date', '<=', $filters->getEndDate());
            })
            ->when($filters->getProductSearch(), function ($q) use ($filters) {
                $search = $filters->getProductSearch();

                $q->where(function ($sub) use ($search) {

                    $sub->whereHas('products', function ($productQuery) use ($search) {
                        $productQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                        ->orWhereHas('groups.items', function ($groupQuery) use ($search) {
                            $groupQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                        });
                });
            });

        return $query->orderByDesc('created_at')
            ->paginate($filters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }

    public function getPromotionByIdWithTranslation(int $id, string $languageCode)
    {
        return $this->model->with([
            'products' => function ($query) use ($languageCode) {
                $query->with([
                    'productColor' => function ($query) use ($languageCode) {
                        $query->withTrashed()->with([
                            'translations' => function ($query) use ($languageCode) {
                                $query->when($languageCode, function ($query) use ($languageCode) {
                                    $query->whereHas('language', function ($query) use ($languageCode) {
                                        $query->where('locale', $languageCode);
                                    });
                                });
                            }
                        ]);
                    }
                ]);
            },
            'files',
            'translations'
        ])->find($id);
    }

    public function getPromotionWIthProductStock(int $promotionId): object
    {
        return $this->model
            ->with(['products.productColor' => function ($query) {
                $query->with(['stocks' => function ($query) {
                    $query->select('product_color_id', 'count')
                        ->where('type', StockTypeEnum::STORE->value);
                }]);
            }])->find($promotionId);
    }

    public function syncProducts(int $promotionId, array $products)
    {
        $promotion = $this->model->find($promotionId);
        $promotion->syncProducts()->sync($products);
    }

    public function syncBranches(int $promotionId, array $branches)
    {
        $promotion = $this->model->find($promotionId);
        $promotion->syncBranches()->sync($branches);
    }

    public function getPromotionWithProducts(object $user = null, string $languageCode)
    {
        $isUserAdmin = false;
        if($user) {
            $isUserAdmin = $user->hasRole(RoleEnum::SUPER_ADMIN->value);
        }
        $query = $this->model
            ->with([
                'products.productColor.translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
                'products.productColor.product.translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->whereDoesntHave('products.productColor', function ($q) {
                $q->where('available_quantity', '=', 0);
            })
            ->whereHas('products', $this->getProductForPromotion($user))
            ->where('type', '=', PromotionTypeEnum::GROUP_DISCOUNT->value)
            ->when(!$isUserAdmin, function ($q) {
                $q->where('is_active', '=', true)
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('end_date', '>=', now())
                    ->whereIn('branch_scope', [PromotionOwnerTypeEnum::ALL, PromotionOwnerTypeEnum::ONLINE_ONLY]);
            });

        if (!$user->is_priority) {
            $query = $query->whereJsonDoesntContain(
                'access_to_promotion',
                PromotionAccessEnum::PRIORITY_USER_ID->value
            );
        }
        if(!$isUserAdmin) {
            $query->where(function ($q) use ($user) {
                $q->whereJsonContains('access_to_promotion', PromotionAccessEnum::ALL->value)
                    ->orWhereJsonContains('access_to_promotion', PromotionAccessEnum::ALL_RANKS->value)
                    ->orWhereJsonContains('access_to_promotion', $user->rank_id);
            });
        }
        return $query->paginate(4);
    }

    public function getProductForPromotion(object|null $user): callable
    {
        return function (BuilderContract $query) use ($user): BuilderContract {
            if (is_null($user)) {
                return $query;
            }
            $this->joinToPromotion($query);
            $this->joinPromotionCountryRegion($query);
            $this->joinProductColor($query);
            $this->joinUserHistory($query, $user->id);
            $this->filterAvailableQuantity($query);
            if (!$user->hasRole(RoleEnum::SUPER_ADMIN->value)) {
                $this->filterCountryRegion($query, $user?->settings->local_country_id);
                $this->filterPVRange($query);
            }
            $this->selectFields($query);

            return $query;
        };
    }

    public function joinToPromotion($query)
    {
        return $query->join(
            'promotions as p',
            'promotion_products.promotion_id',
            '=',
            'p.id'
        );
    }

    public function joinProductColor(BuilderContract $query): BuilderContract
    {
        return $query->join(
            'product_colors as pc2',
            'promotion_products.product_colors_id',
            '=',
            'pc2.id'
        );
    }

    public function filterAvailableQuantity(BuilderContract $query): BuilderContract
    {
        return $query->where('pc2.available_quantity', '>', 0);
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
        return $query
            ->select('promotion_products.*');
    }
}
