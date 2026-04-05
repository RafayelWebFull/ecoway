<?php

namespace App\Services;

use App\Repository\NationalityRepositoryInterface;

final class NationalityService
{
    public function __construct(
        private readonly NationalityRepositoryInterface $nationalityRepository
    ){}

    public function getNationalities()
    {
        return $this->nationalityRepository->all();
    }
}
