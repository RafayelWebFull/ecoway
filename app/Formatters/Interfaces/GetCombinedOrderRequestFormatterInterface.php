<?php

namespace App\Formatters\Interfaces;

interface GetCombinedOrderRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getOrderNumber(): ?int;

    public function getCombinedOrderNumber(): ?int;

    public function getSsidOrName(): ?string;

    public function getStatus(): ?int;

    public function getLocalCountryId(): ?int;

    public function getLocalCountryRegionId(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
