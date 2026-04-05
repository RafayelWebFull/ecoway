<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\LandingSection;
use App\Repository\LandingSectionRepositoryInterface;

final class LandingSectionRepository extends BaseRepository implements LandingSectionRepositoryInterface
{
    public function __construct(
        LandingSection $model
    ) {
        parent::__construct($model);
    }

    public function getSectionsForUpdate(?string $languageCode): object
    {
        return $this->model->with([
            'translations' => function ($query) use ($languageCode) {
                $query->when($languageCode, function ($query) use ($languageCode) {
                    $query->whereHas('language', function ($query) use ($languageCode) {
                        $query->where('locale', $languageCode);
                    });
                });
            },
            'subSections' => function ($query) use ($languageCode) {
                $query->with([
                    'translations' => function ($query) use ($languageCode) {
                        $query->when($languageCode, function ($query) use ($languageCode) {
                            $query->whereHas('language', function ($query) use ($languageCode) {
                                $query->where('locale', $languageCode);
                            });
                        });
                    },
                ]);
            },
        ])
            ->get();
    }

    public function getForLanding(string $languageCode): object
    {
        return $this->model->with([
            'translations' => function ($query) use ($languageCode) {
                $query->whereHas('language', function ($query) use ($languageCode) {
                    $query->where('locale', $languageCode);
                });
            },
            'subSections' => function ($query) use ($languageCode) {
                $query->with([
                    'files' => function ($query) {
                        $query->where('is_active', true); // Filter active files here
                    },
                    'translations' => function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    },
                ]);
            },
        ])
            ->get();
    }
}
