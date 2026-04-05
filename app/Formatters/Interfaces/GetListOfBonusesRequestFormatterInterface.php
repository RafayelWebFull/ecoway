<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetListOfBonusesRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPeriodId(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
