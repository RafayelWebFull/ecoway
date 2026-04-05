<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\BrandRequestFormatterInterface;

interface BrandRepositoryInterface extends BaseRepositoryInterface
{

    public function filterBrands(BrandRequestFormatterInterface $filters);

    public function getSingleBrand(int $brandId, ?string $languageCode): object;

    public function getBrandOrderByPriorityStatus(): object;
}
