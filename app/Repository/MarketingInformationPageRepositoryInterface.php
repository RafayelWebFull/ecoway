<?php

namespace App\Repository;

interface MarketingInformationPageRepositoryInterface extends BaseRepositoryInterface
{
    public function getSingleManagementInformationPage(string $marketingInformationPageSlug, string $languageCode);

    public function getSingleManagementInformationPages(?string $languageCode): object;
}
