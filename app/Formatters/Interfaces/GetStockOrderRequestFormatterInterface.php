<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetStockOrderRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getUserId(): ?int;

    public function getCode(): ?string;

    public function getOrderNumber(): ?string;

    public function getStatus(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
