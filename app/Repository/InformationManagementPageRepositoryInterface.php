<?php

declare(strict_types=1);

namespace App\Repository;

interface InformationManagementPageRepositoryInterface extends BaseRepositoryInterface
{
    public function getInformationManagementPages(): object;

    public function getSingleInformationManagementPage(string $informationManagementPageSlug, array $data): object;
}
