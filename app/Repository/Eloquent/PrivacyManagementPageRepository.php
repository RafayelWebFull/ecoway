<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\PrivacyManagementPage;
use App\Repository\PrivacyManagementPageRepositoryInterface;

final class PrivacyManagementPageRepository extends BaseRepository implements PrivacyManagementPageRepositoryInterface
{
    public function __construct(
        PrivacyManagementPage $model
    ) {
        parent::__construct($model);
    }

    public function getPages(?string $languageCode): object
    {
        return $this->model
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->get();
    }
}
