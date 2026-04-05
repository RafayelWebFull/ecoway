<?php

declare(strict_types=1);

namespace App\Repository;

interface LanguageRepositoryInterface extends BaseRepositoryInterface
{
    public function getActiveLanguages(): object;

    public function getIdsByKeys(array $locales): array;
}
