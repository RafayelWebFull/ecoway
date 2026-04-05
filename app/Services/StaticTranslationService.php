<?php

namespace App\Services;

use App\Formatters\Interfaces\GetStaticTranslationRequestFormatterInterface;
use App\Jobs\ExportTranslationJob;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\StaticTranslationRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class StaticTranslationService
{
    public function __construct(
        private StaticTranslationRepositoryInterface $staticTranslationRepository,
        private GetStaticTranslationRequestFormatterInterface $getStaticTranslationRequestFormatter,
        private LanguageRepository $languageRepository,
    ) {}

    public function getStaticTranslation(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getStaticTranslationRequestFormatter)($filters);
            $staticTranslationsKeyIds = $this->staticTranslationRepository->staticTranslationsKeyIds($formatedFilters);

            $languageIds = $this->languageRepository->getIdsByKeys([
                $formatedFilters->getSecondaryLanguageCode(),
                $formatedFilters->getPrimaryLanguageCode(),
            ]);

            if ($formatedFilters->getIsOnlyNotTranslated()) {
                $staticTranslationsKeyIds = $this->staticTranslationRepository
                    ->filterTranslatedKeyIds($staticTranslationsKeyIds, $formatedFilters->getSecondaryLanguageCode());
            }

            $staticTranslationsCollection = $this->staticTranslationRepository->getStaticTranslations($staticTranslationsKeyIds, $languageIds);

            return $this->paginateStaticTranslationsCollection($staticTranslationsCollection, $formatedFilters);

        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function paginateStaticTranslationsCollection(
        $staticTranslationsCollection,
        GetStaticTranslationRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {
        $staticTranslationsArrayData = $staticTranslationsCollection->toArray();
        $page = $formatedFilters->getPage();
        $perPage = $formatedFilters->getPerPage() ?: config('paginationCounts.defaultLimit');

        $page = $page ?: (LengthAwarePaginator::resolveCurrentPage() ?: 1);
        $items = array_slice($staticTranslationsArrayData, ($page - 1) * $perPage, $perPage);

        return new LengthAwarePaginator(
            $items,
            count($staticTranslationsArrayData),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
    }

    public function createStaticTranslation(array $data): bool
    {
        try {
            $staticTranslationKeyId = $data['static_translation_key_id'];
            $languageId = $data['language_id'];
            $content = $data['content'];

            DB::beginTransaction();
            $this->staticTranslationRepository->updateOrCreate(
                ['static_translation_key_id' => $staticTranslationKeyId, 'language_id' => $languageId],
                ['content' => $content]
            );
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getAllTranslations(array $data): array|false
    {
        try {
            $languageCode = $data['language_code'];

            $staticTranslations = $this->staticTranslationRepository->getAllTranslations($languageCode);
            $data = [];
            foreach ($staticTranslations as $staticTranslation) {
                $data[$staticTranslation->staticTranslationKey->key] = $staticTranslation->content;
            }

            return $data;

        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportTranslations(array $filters): bool
    {
        try {
            $user = auth()->user();
            dispatch(new ExportTranslationJob($filters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getStaticTranslationForExport(array $filters): array|false
    {
        try {
            $formatedFilters = ($this->getStaticTranslationRequestFormatter)($filters);
            $staticTranslationsKeyIds = $this->staticTranslationRepository->staticTranslationsKeyIds($formatedFilters);

            if ($formatedFilters->getIsOnlyNotTranslated()) {
                $staticTranslationsKeyIds = $this->staticTranslationRepository
                    ->filterTranslatedKeyIds($staticTranslationsKeyIds, $formatedFilters->getSecondaryLanguageCode());
            }

            return $this->staticTranslationRepository->getStaticTranslationsForExport($staticTranslationsKeyIds);

        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
