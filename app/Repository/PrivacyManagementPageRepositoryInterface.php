<?php

declare(strict_types=1);

namespace App\Repository;

interface PrivacyManagementPageRepositoryInterface extends BaseRepositoryInterface
{
    public function getPages(?string $languageCode): object;
}
