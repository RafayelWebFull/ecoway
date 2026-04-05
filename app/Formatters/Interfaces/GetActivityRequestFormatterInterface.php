<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetActivityRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getUserId(): ?int;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getPartnerNameOrSsid(): ?string;

    public function getRoleId(): ?int;

    public function getOrderId(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
