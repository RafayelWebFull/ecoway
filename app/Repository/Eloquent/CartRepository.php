<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\PromotionAccessEnum;
use App\Enums\PromotionOwnerTypeEnum;
use App\Enums\RoleEnum;
use App\Enums\StockTypeEnum;
use App\Exceptions\DatabaseException;
use App\Formatters\Interfaces\CartRequestFormatterInterface;
use App\Models\Cart;
use App\Repository\CartRepositoryInterface;
use Exception;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Support\Facades\DB;

final class CartRepository extends BaseRepository implements CartRepositoryInterface
{
    public function __construct(
        Cart $model
    ) {
        parent::__construct($model);
    }

    public function getUserCart(object $user, CartRequestFormatterInterface $filters)
    {
        $query = $this->model->where('user_id', $user->id)->newQuery();

        $this->applyLanguageFilter($query, $filters->getLanguageCode() ?? config('app.locale'));

        return $query->with([
            'productColor.stocks' => function ($query) {
                $query->select('product_color_id', 'count')
                    ->where('type', StockTypeEnum::STORE->value);
            },
            'productColor.promotionProducts' => $this->getPromotionForProducts($user)
        ])->get();
    }

    private function applyLanguageFilter($query, string $languageCode): void
    {
        $query->with([
            'productColor' => function ($query) use ($languageCode) {
                $query->with([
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
                ]);
            },
        ]);
    }

    public function forceDeleteCart(Cart $cart): void
    {
        try {
            DB::beginTransaction();
            $cart->forceDelete();
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw new DatabaseException($e->getMessage(), $e->getCode(), $e);
        }
    }

    public function createOrUpdate($searchAttributes, $changeAttributes): void
    {
        try {
            DB::beginTransaction();
            $this->model->updateOrCreate($searchAttributes, $changeAttributes);
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw new DatabaseException($e->getMessage(), $e->getCode(), $e);
        }
    }

    public function getProductsFromCart(int $userId)
    {
        return $this->model->where('user_id', $userId)
            ->with('productColor.product')->get();
    }
    public function deleteByProductColorId(int $productColorId): void
    {
        $this->model->where('product_color_id', $productColorId)->forceDelete();
    }

    public function deletePromotionUsedProduct(int $promotionId): void
    {
        $this->model->where('promotion_id', $promotionId)->forceDelete();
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
