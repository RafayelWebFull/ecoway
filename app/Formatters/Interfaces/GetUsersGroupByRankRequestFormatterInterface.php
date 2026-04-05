<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetUsersGroupByRankRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLocalCountryId(): ?int;

    public function getLocalCountryRegionId(): ?int;

    public function getRankId(): ?int;

    public function getName(): ?string;
}
