<?php

declare(strict_types=1);

namespace App\Repository;

interface LandingSectionRepositoryInterface extends BaseRepositoryInterface
{
    public function getSectionsForUpdate(?string $languageCode): object;

    public function getForLanding(string $languageCode): object;
}
