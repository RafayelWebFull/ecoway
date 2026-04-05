<?php

namespace App\Formatters\Interfaces;

interface GetProductFromBranchStockRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getProductColorCode(): ?string;

    public function getBrandId(): ?int;

    public function getBranchId(): ?int;

    public function getProductColorName(): ?string;

    public function getLanguageCode(): string;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
