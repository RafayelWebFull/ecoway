<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\Language;
use App\Repository\LanguageRepositoryInterface;

final class LanguageRepository extends BaseRepository implements LanguageRepositoryInterface
{
    public function __construct(
        Language $model
    ) {
        parent::__construct($model);
    }

    public function getActiveLanguages(): object
    {
        return $this->model
            ->where('is_active', 1)
            ->get();
    }

    public function getIdsByKeys(array $locales): array
    {
        return $this->model->whereIn('locale', $locales)->pluck('id')->toArray();
    }
}
