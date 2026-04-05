<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetStockAnalyticsRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): string;

    public function getWarehouseId(): ?int;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getProducts(): ?array;

    public function getBrands(): ?array;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
