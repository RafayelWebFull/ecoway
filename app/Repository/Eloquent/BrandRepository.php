<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\BrandRequestFormatterInterface;
use App\Models\Brand;
use App\Repository\BrandRepositoryInterface;

final class BrandRepository extends BaseRepository implements BrandRepositoryInterface
{
    public function __construct(
        Brand $model
    ) {
        parent::__construct($model);
    }

    public function filterBrands(BrandRequestFormatterInterface $filters)
    {
        $query = $this->model->newQuery();

        $this->applyLanguageFilter($query, $filters->getLanguageCode());

        if ($filters->getIsActive() !== null) {
            $this->applyIsActiveFilter($query, $filters->getIsActive());
        }

        if ($filters->getSearch() !== null) {
            $this->applySearchFilter($query, $filters->getSearch());
        }

        return $query->orderBy('priority_status')->get();
    }

    private function applyLanguageFilter($query, string $languageCode): void
    {
        $query
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ]);
    }

    private function applySearchFilter($query, string $searchTerm): void
    {
        $query->where(function ($query) use ($searchTerm) {
            $query->whereHas('translations', function ($query) use ($searchTerm) {
                $query->where('name', 'like', '%'.$searchTerm.'%');
            });
        });
    }

    private function applyIsActiveFilter($query, bool $isActive): void
    {
        $query->where('is_active', $isActive);
    }

    public function getSingleBrand(int $brandId, ?string $languageCode): object
    {
        return $this->model
            ->where('id', $brandId)
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->first();
    }

    public function getBrandOrderByPriorityStatus(): object
    {
        return $this->model
            ->orderByDesc('priority_status')
            ->first();
    }
}
