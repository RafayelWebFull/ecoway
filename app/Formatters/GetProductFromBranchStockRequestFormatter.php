<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetProductFromBranchStockRequestFormatterInterface;

final class GetProductFromBranchStockRequestFormatter implements GetProductFromBranchStockRequestFormatterInterface
{
    protected ?string $productColorCode;

    protected ?int $branchId;

    protected ?int $brandId;

    protected string $languageCode;

    protected ?string $productColorName;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->productColorCode = mOptimal($request['product_color_code'] ?? null);
        $this->brandId = mOptimal($request['brand_id'] ?? null, 'int');
        $this->branchId = mOptimal($request['branch_id'] ?? null, 'int');
        $this->productColorName = mOptimal($request['product_color_name'] ?? null);
        $this->languageCode = mOptimal($request['language_code']);
        $this->perPage = mOptimal($request['per_page'] ?? null, 'int');
        $this->page = mOptimal($request['page'] ?? null, 'int');

        return $this;
    }

    public function getProductColorCode(): ?string
    {
        return $this->productColorCode;
    }

    public function getBrandId(): ?int
    {
        return $this->brandId;
    }

    public function getBranchId(): ?int
    {
        return $this->branchId;
    }

    public function getProductColorName(): ?string
    {
        return $this->productColorName;
    }

    public function getLanguageCode(): string
    {
        return $this->languageCode;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }
}
