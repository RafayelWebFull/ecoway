<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetStaticTranslationRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface StaticTranslationRepositoryInterface extends BaseRepositoryInterface
{
    public function staticTranslationsKeyIds(GetStaticTranslationRequestFormatterInterface $formatedFilters): array;

    public function filterTranslatedKeyIds(array $keyIds, string $secondaryLanguageCode): array;

    public function getStaticTranslations(array $staticTranslationsKeyIds, array $languageIds): object;

    public function getStaticTranslationsForExport(array $staticTranslationsKeyIds): array;

    public function getAllTranslations(string $languageCode): object;
}
