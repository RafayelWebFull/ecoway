<?php

namespace App\Formatters\Interfaces;

interface PromotionFilterRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getType(): ?int;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getProductSearch(): ?string;

    public function getPerPage(): ?int;

    public function getPage(): ?int;

    public function getBranchRestrictions(): ?array;
}
