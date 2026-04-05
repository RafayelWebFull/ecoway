<?php

namespace App\Formatters\Interfaces;

interface GetDeliveryWithdrawRequestRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getStatus(): ?int;

    public function getPeriodId(): ?int;

    public function getDeliveryId(): ?int;

    public function getType(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
