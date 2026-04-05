<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exceptions\DatabaseException;
use App\Formatters\Interfaces\GetAllProductsForBranchRequestFormatterInterface;
use App\Formatters\Interfaces\ProductRequestFormaterInterface;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface extends BaseRepositoryInterface
{
    public function filterProducts(ProductRequestFormaterInterface $filters);

    public function getSingleProduct(string $productSlug, ProductRequestFormaterInterface $filters);

    /**
     * @param Product $product
     * @return void
     *
     * @throws DatabaseException
     */
    public function forceDeleteProduct(Product $product): void;

    public function getProductsForPreview(array $productIds): object;

    public function getAllProductsForBranchOrder(
        GetAllProductsForBranchRequestFormatterInterface $formattedFilters,
        int $branchId
    ): LengthAwarePaginator;

}
