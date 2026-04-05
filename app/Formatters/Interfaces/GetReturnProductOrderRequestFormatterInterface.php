<?php

namespace App\Formatters\Interfaces;

interface GetReturnProductOrderRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getProductColorCode(): ?string;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getBranchId(): ?int;

    public function getStatus(): ?int;

    public function getLanguageCode(): string;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
