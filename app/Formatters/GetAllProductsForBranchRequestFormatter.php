<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetAllProductsForBranchRequestFormatterInterface;

final class GetAllProductsForBranchRequestFormatter implements GetAllProductsForBranchRequestFormatterInterface
{
    protected ?array $brand;

    protected ?array $category;

    protected ?string $productNameOrCode;

    protected int $branchStockType;

    protected string $languageCode;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->brand = mOptimal($request['brand'] ?? null, 'array');
        $this->category = mOptimal($request['category'] ?? null, 'array');
        $this->productNameOrCode = mOptimal($request['product_name_or_code'] ?? null);
        $this->branchStockType = mOptimal($request['branch_stock_type'], 'int');
        $this->languageCode = mOptimal($request['language_code']);
        $this->perPage = mOptimal($request['per_page'] ?? null, 'int');
        $this->page = mOptimal($request['page'] ?? null, 'int');

        return $this;
    }

    public function getBrand(): ?array
    {
        return $this->brand;
    }

    public function getCategory(): ?array
    {
        return $this->category;
    }

    public function getProductNameOrCode(): ?string
    {
        return $this->productNameOrCode;
    }

    public function getLanguageCode(): string
    {
        return $this->languageCode;
    }

    public function getBranchStockType(): int
    {
        return $this->branchStockType;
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
