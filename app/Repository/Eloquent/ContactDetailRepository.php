<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\ContactDetail;
use App\Repository\ContactDetailRepositoryInterface;

final class ContactDetailRepository extends BaseRepository implements ContactDetailRepositoryInterface
{
    public function __construct(
        ContactDetail $model
    ) {
        parent::__construct($model);
    }

    public function getContacts(?string $languageCode): object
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
                'contacts' => function ($query) use ($languageCode) {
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
}
