<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\GetPagesRequestFormatterInterface;
use App\Models\Page;
use App\Repository\PageRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class PageRepository extends BaseRepository implements PageRepositoryInterface
{
    public function __construct(
        Page $model
    ) {
        parent::__construct($model);
    }

    public function getPages(GetPagesRequestFormatterInterface $formatedFilters): LengthAwarePaginator
    {
        $languageCode = $formatedFilters->getLanguageCode();
        $name = $formatedFilters->getName();
        $perPage = $formatedFilters->getPerPage();

        return $this->model->newQuery()
            ->with(['translations' => function ($query) use ($languageCode) {
                $query->when($languageCode, function ($query) use ($languageCode) {
                    $query->whereHas('language', function ($query) use ($languageCode) {
                        $query->where('locale', $languageCode);
                    });
                });
            }])
            ->when($name, function ($query) use ($name) {
                $query->whereHas('translations', function ($query) use ($name) {
                    $query->where('name', 'LIKE', '%'.$name.'%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));

    }

    public function getSinglePage(int $pageId, ?string $languageCode): object
    {
        return $this->model
            ->where('id', $pageId)
            ->with(['translations' => function ($query) use ($languageCode) {
                $query->when($languageCode, function ($query) use ($languageCode) {
                    $query->whereHas('language', function ($query) use ($languageCode) {
                        $query->where('locale', $languageCode);
                    });
                });
            }])
            ->first();
    }

    public function getForFooter(GetPagesRequestFormatterInterface $formatedFilters): object
    {
        $languageCode = $formatedFilters->getLanguageCode();
        return $this->model->newQuery()
            ->with(['translations' => function ($query) use ($languageCode) {
                $query->when($languageCode, function ($query) use ($languageCode) {
                    $query->whereHas('language', function ($query) use ($languageCode) {
                        $query->where('locale', $languageCode);
                    });
                });
            }])->get();
    }
}
