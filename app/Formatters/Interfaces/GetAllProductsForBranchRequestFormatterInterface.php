<?php

namespace App\Formatters\Interfaces;

interface GetAllProductsForBranchRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getBrand(): ?array;

    public function getCategory(): ?array;

    public function getProductNameOrCode(): ?string;

    public function getBranchStockType(): int;

    public function getLanguageCode(): string;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
