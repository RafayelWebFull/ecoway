<?php

namespace App\Repository\Eloquent;

use App\Models\AcademyPage;
use App\Repository\AcademyPageRepositoryInterface;

final class AcademyPageRepository extends BaseRepository implements AcademyPageRepositoryInterface
{
    public function __construct(
        AcademyPage $model
    ) {
        parent::__construct($model);
    }

    public function getSingleManagementInformationPage(string $academyPageSlug, string $languageCode)
    {
        return $this->model->where('slug', $academyPageSlug)
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])->first();
    }

    public function getSingleManagementInformationPages(?string $languageCode): object
    {
        return $this->model->with([
            'translations' => function ($query) use ($languageCode) {
                $query->when($languageCode, function ($query) use ($languageCode) {
                    $query->whereHas('language', function ($query) use ($languageCode) {
                        $query->where('locale', $languageCode);
                    });
                });
            },
        ])->get();
    }
}
