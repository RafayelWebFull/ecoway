<?php

namespace App\Formatters\Interfaces;

interface GetOrderListForPartnerRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getStatus(): ?int;

    public function getOrderNumber(): ?int;

    public function getWarehouseId(): ?int;

    public function getCurrency(): ?int;

    public function getAmountTo(): ?int;

    public function getAmountFrom(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
