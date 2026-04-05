<?php

namespace App\Repository;

interface AcademyPageRepositoryInterface extends BaseRepositoryInterface
{
    public function getSingleManagementInformationPage(string $academyPageSlug, string $languageCode);

    public function getSingleManagementInformationPages(?string $languageCode): object;
}
