<?php

namespace App\Repository\Eloquent;

use App\Models\InformationManagementPage;
use App\Repository\InformationManagementPageRepositoryInterface;

final class InformationManagementPageRepository extends BaseRepository implements InformationManagementPageRepositoryInterface
{
    public function __construct(
        InformationManagementPage $model
    ) {
        parent::__construct($model);
    }

    public function getInformationManagementPages(): object
    {
        return $this->model->with(['translations'])->get();
    }

    public function getSingleInformationManagementPage(string $informationManagementPageSlug, array $data): object
    {
        $languageCode = $data['language_code'] ?? null;

        return $this->model->where('slug', $informationManagementPageSlug)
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
}
