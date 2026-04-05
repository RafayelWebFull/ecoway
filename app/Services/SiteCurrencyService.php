<?php

namespace App\Services;

use App\Repository\SiteCurrencyRepositoryInterface;

final readonly class SiteCurrencyService
{
    public function __construct(
        private SiteCurrencyRepositoryInterface $siteCurrencyRepository
    ) {}

    public function getSiteCurrencies(): object
    {
        return $this->siteCurrencyRepository->all();
    }
}
