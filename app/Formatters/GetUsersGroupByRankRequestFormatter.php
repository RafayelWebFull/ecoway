<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetUsersGroupByRankRequestFormatterInterface;

final class GetUsersGroupByRankRequestFormatter implements GetUsersGroupByRankRequestFormatterInterface
{
    protected ?int $localCountryId;
    protected ?int $localCountryRegionId;

    protected ?int $rankId;

    protected ?string $name;

    public function __invoke(array $request): self
    {
        $this->localCountryId = isset($request['local_country_id']) ? (int) $request['local_country_id'] : null;
        $this->localCountryRegionId = isset($request['local_country_region_id']) ?
            (int) $request['local_country_region_id'] : null;
        $this->rankId = isset($request['rank_id']) ? (int) $request['rank_id'] : null;
        $this->name = isset($request['name']) ? (string) $request['name'] : null;

        return $this;
    }

    public function getLocalCountryId(): ?int
    {
        return $this->localCountryId;
    }

    public function getLocalCountryRegionId(): ?int
    {
        return $this->localCountryRegionId;
    }

    public function getRankId(): ?int
    {
        return $this->rankId;
    }

    public function getName(): ?string
    {
        return $this->name;
    }
}
