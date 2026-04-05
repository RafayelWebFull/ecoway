<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GeneralStockTransactionRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): ?string;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getBrandId(): ?int;

    public function getCode(): ?string;

    public function getState(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
