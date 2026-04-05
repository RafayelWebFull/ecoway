<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetStockAnalyticsRequestFormatter implements GetStockAnalyticsRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected string $languageCode;

    protected ?int $warehouseId;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?array $products;

    protected ?array $brands;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->languageCode = mOptimal($request['language_code']);
        $this->warehouseId = isset($request['warehouse_id']) ? (int) $request['warehouse_id'] : null;
        $this->startDate = mOptimal($request['start_date'] ?? null);
        $this->endDate = mOptimal($request['end_date'] ?? null);
        $this->products = mOptimal($request['products'] ?? null, 'array');
        $this->brands = mOptimal($request['brands'] ?? null, 'array');
        $this->perPage = mOptimal($request['per_page'] ?? null, 'int');
        $this->page = mOptimal($request['page'] ?? null, 'int');

        return $this;
    }

    public function getLanguageCode(): string
    {
        return $this->languageCode;
    }

    public function getWarehouseId(): ?int
    {
        return $this->warehouseId;
    }

    public function getStartDate(): ?string
    {
        return $this->normalizeStartDate($this->startDate);
    }

    public function getEndDate(): ?string
    {
        return $this->normalizeEndDate($this->endDate);
    }

    public function getProducts(): ?array
    {
        return $this->products;
    }

    public function getBrands(): ?array
    {
        return $this->brands;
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
