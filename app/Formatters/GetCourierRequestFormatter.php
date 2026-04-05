<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetCourierRequestFormatterInterface;

final class GetCourierRequestFormatter implements GetCourierRequestFormatterInterface
{
    protected ?string $name;

    protected ?int $countryId;

    protected ?int $regionId;

    public function __invoke(array $request): self
    {
        $this->name = isset($request['name']) ? (string) $request['name'] : null;
        $this->countryId = isset($request['local_country_id']) ? (int) $request['local_country_id'] : null;
        $this->regionId = isset($request['local_country_region_id']) ? (int) $request['local_country_region_id'] : null;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getCountryId(): ?int
    {
        return $this->countryId;
    }

    public function getRegionId(): ?int
    {
        return $this->regionId;
    }
}
