<?php

namespace App\Repository\Eloquent;

use App\Models\MarketingInformationPage;
use App\Repository\MarketingInformationPageRepositoryInterface;

final class MarketingInformationPageRepository extends BaseRepository implements MarketingInformationPageRepositoryInterface
{
    public function __construct(
        MarketingInformationPage $model
    ) {
        parent::__construct($model);
    }

    public function getSingleManagementInformationPage(string $marketingInformationPageSlug, string $languageCode)
    {
        return $this->model->where('slug', $marketingInformationPageSlug)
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
