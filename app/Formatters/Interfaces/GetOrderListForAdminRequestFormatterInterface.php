<?php

namespace App\Formatters\Interfaces;

interface GetOrderListForAdminRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getSsidOrName(): ?string;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getStatus(): ?int;

    public function getStockForBranch(): ?int;

    public function getOrderNumber(): ?int;

    public function getCode(): ?string;

    public function getWarehouseId(): ?int;

    public function getCurrency(): ?int;

    public function getNotifyMe(): ?bool;

    public function getIsPriority(): ?bool;

    public function getCombined(): ?bool;

    public function getSingle(): ?bool;

    public function getIsValidForCombine(): ?bool;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
