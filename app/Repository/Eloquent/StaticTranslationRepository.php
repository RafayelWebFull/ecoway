<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\GetStaticTranslationRequestFormatterInterface;
use App\Models\StaticTranslation;
use App\Repository\StaticTranslationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class StaticTranslationRepository extends BaseRepository implements StaticTranslationRepositoryInterface
{
    public function __construct(
        StaticTranslation $model
    ) {
        parent::__construct($model);
    }

    public function staticTranslationsKeyIds(GetStaticTranslationRequestFormatterInterface $formatedFilters): array
    {
        $content = $formatedFilters->getContent();
        $primaryLanguageCode = $formatedFilters->getPrimaryLanguageCode();

        return $this->model
            ->whereHas('language', function ($query) use ($primaryLanguageCode) {
                $query->where('locale', $primaryLanguageCode);
            })
            ->when($content, function ($query) use ($content) {
                $query->where('content', 'LIKE', '%'.$content.'%');
            })
            ->pluck('static_translation_key_id')
            ->toArray();
    }

    public function filterTranslatedKeyIds(array $keyIds, string $secondaryLanguageCode): array
    {
        $translatedKeyIds = $this->model
            ->whereIn('static_translation_key_id', $keyIds)
            ->whereHas('language', function ($query) use ($secondaryLanguageCode) {
                $query->where('locale', $secondaryLanguageCode);
            })
            ->pluck('static_translation_key_id')
            ->toArray();

        return array_diff($keyIds, $translatedKeyIds);
    }

    public function getStaticTranslationsForExport(array $staticTranslationsKeyIds): array
    {
        return $this->model
            ->whereIn('static_translation_key_id', $staticTranslationsKeyIds)
            ->with(['staticTranslationKey', 'language'])
            ->get()
            ->groupBy(fn ($translation) => $translation->staticTranslationKey->key)
            ->map(fn ($group) => $group->values()->all())
            ->values()
            ->all();
    }

    public function getStaticTranslations(array $staticTranslationsKeyIds, array $languageIds): object
    {
        $paginatedResults = $this->model
            ->whereIn('static_translation_key_id', $staticTranslationsKeyIds)
            ->whereIn('language_id', $languageIds)
            ->with(['staticTranslationKey', 'language'])
            ->orderBy('static_translation_key_id')
            ->get();

        return $paginatedResults->groupBy(function ($translation) {
            return $translation->staticTranslationKey->key;
        })->transform(function ($group) {
            return $group->values()->all();
        });
    }

    public function getAllTranslations(string $languageCode): object
    {
        return $this->model
            ->with(['staticTranslationKey', 'language'])
            ->whereHas('language', function ($query) use ($languageCode) {
                $query->where('locale', $languageCode);
            })
            ->get();
    }
}
