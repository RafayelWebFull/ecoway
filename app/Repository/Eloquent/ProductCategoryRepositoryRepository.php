<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\ProductCategoryRequestFormatterInterface;
use App\Models\ProductCategory;
use App\Repository\ProductCategoryRepositoryInterface;

final class ProductCategoryRepositoryRepository extends BaseRepository implements ProductCategoryRepositoryInterface
{
    public function __construct(
        ProductCategory $model
    ) {
        parent::__construct($model);
    }

    public function filterCategories(ProductCategoryRequestFormatterInterface $filters)
    {
        $query = $this->filterCategoryQuery($filters);

        return $query->paginate($filters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }

    public function getForShoppingPage(ProductCategoryRequestFormatterInterface $filters)
    {
        $query = $this->filterCategoryQuery($filters);

        return $query->get();
    }

    private function filterCategoryQuery(ProductCategoryRequestFormatterInterface $filters)
    {
        $query = $this->model->newQuery();

        $this->applyLanguageFilter($query, $filters->getLanguageCode() ?? config('app.locale'));

        if ($filters->getIsActive() !== null) {
            $this->applyIsActiveFilter($query, $filters->getIsActive());
        }

        if ($filters->getIsTop() !== null) {
            $this->applyIsTopFilter($query, $filters->getIsTop());
        }

        return $query->orderByDesc('created_at');
    }

    private function applyLanguageFilter($query, string $languageCode): void
    {
        $query->with([
            'translations' => function ($query) use ($languageCode) {
                $query->when($languageCode, function ($query) use ($languageCode) {
                    $query->whereHas('language', function ($query) use ($languageCode) {
                        $query->where('locale', $languageCode);
                    });
                });
            },
        ]);
    }

    private function applyIsActiveFilter($query, ?bool $getIsActive): void
    {
        $query->where('is_active', $getIsActive);
    }

    private function applyIsTopFilter($query, ?bool $getIsTop): void
    {
        $query->where('is_top', $getIsTop);
    }

    public function getProductCategory(int $productCategoryId, ProductCategoryRequestFormatterInterface $formatedFilters): object
    {
        $languageCode = $formatedFilters->getLanguageCode() ?? null;
        return $this->model
            ->where('id', $productCategoryId)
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
}
