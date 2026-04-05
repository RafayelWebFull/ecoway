<?php

namespace App\Formatters\Interfaces;

interface GetPeriodListRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
