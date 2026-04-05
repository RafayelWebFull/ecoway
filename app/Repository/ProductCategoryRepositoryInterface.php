<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\ProductCategoryRequestFormatterInterface;

interface ProductCategoryRepositoryInterface extends BaseRepositoryInterface
{
    public function filterCategories(ProductCategoryRequestFormatterInterface $filters);

    public function getProductCategory(int $productCategoryId, ProductCategoryRequestFormatterInterface $formatedFilters): object;
}
