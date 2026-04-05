<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetPagesRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface PageRepositoryInterface extends BaseRepositoryInterface
{
    public function getPages(GetPagesRequestFormatterInterface $formatedFilters): LengthAwarePaginator;

    public function getSinglePage(int $pageId, ?string $languageCode): object;

    public function getForFooter(GetPagesRequestFormatterInterface $formatedFilters): object;
}
