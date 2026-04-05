<?php

namespace App\Formatters\Interfaces;

interface GetCourierRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getName(): ?string;

    public function getCountryId(): ?int;

    public function getRegionId(): ?int;
}
