<?php

declare(strict_types=1);

namespace App\Repository;

use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use App\Exceptions\DatabaseException;
use App\Formatters\Interfaces\CartRequestFormatterInterface;
use App\Models\Cart;

interface CartRepositoryInterface extends BaseRepositoryInterface
{
    public function getUserCart(object $user, CartRequestFormatterInterface $filters);

    /**
     * @param Cart $cart
     * @return void
     *
     * @throws DatabaseException
     */
    public function forceDeleteCart(Cart $cart): void;

    /**
     * @param $searchAttributes
     * @param $changeAttributes
     * @return void
     *
     * @throws DatabaseException
     */
    public function createOrUpdate($searchAttributes, $changeAttributes): void;

    public function getProductsFromCart(int $userId);

    public function deleteByProductColorId(int $productColorId): void;

    public function deletePromotionUsedProduct(int $promotionId): void;

    public function getPromotionForProducts(object $user): callable;

    public function joinToPromotion(BuilderContract $query): BuilderContract;

    public function filterActivePromotion(BuilderContract $query): BuilderContract;

    public function filterBranchScope(BuilderContract $query): BuilderContract;

    public function joinUserHistory(BuilderContract $query, int $userId): BuilderContract;

    public function filterAccessToPromotion(BuilderContract $query, object $user): BuilderContract;

    public function joinPromotionCountryRegion(BuilderContract $query): BuilderContract;

    public function filterCountryRegion(BuilderContract $query, int $localCountry): BuilderContract;

    public function filterPVRange(BuilderContract $query): BuilderContract;

    public function selectFields(BuilderContract $query): BuilderContract;
}
