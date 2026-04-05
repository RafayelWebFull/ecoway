<?php

namespace App\Traits;

use App\Repository\LanguageRepositoryInterface;

trait GetLanguageIdTrait
{
    public function getLanguageId(string $languageCode)
    {
        $languageRepo = app(LanguageRepositoryInterface::class);

        return $languageRepo->firstWhere(['locale' => $languageCode])->id;
    }
}
