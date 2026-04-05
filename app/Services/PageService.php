<?php

namespace App\Services;

use App\Formatters\Interfaces\GetPagesRequestFormatterInterface;
use App\Repository\LanguageRepositoryInterface;
use App\Repository\PageRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class PageService
{
    public function __construct(
        private PageRepositoryInterface $pageRepository,
        private LanguageRepositoryInterface $languageRepository,
        private GetPagesRequestFormatterInterface $getPagesRequestFormatter,
    ) {}

    public function updateOrCreate(array $validatedData): bool
    {
        try {
            DB::beginTransaction();
            foreach ($validatedData['pages'] as $pageData) {
                $page = isset($pageData['id'])
                    ? $this->updatePage($pageData)
                    : $this->createPage($pageData);

                if (isset($pageData['translatable_info'])) {
                    $this->syncPageTranslatableInfo($pageData['translatable_info'], $page);
                }
            }
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updatePage(array $pageData): object
    {
        $page = $this->pageRepository->find($pageData['id']);
        $page->update($pageData);

        return $page;
    }

    private function createPage(array $pageData): object
    {
        return $this->pageRepository->create($pageData);
    }

    private function syncPageTranslatableInfo(array $translatableInfo, object $page): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $language = $this->languageRepository->firstWhere(['locale' => $lang]);
            $data['language_id'] = $language->id;
            $page->translations()->updateOrCreate(
                ['language_id' => $data['language_id']],
                $data
            );
        }
    }

    public function deletePage(int $pageId): bool
    {
        try {
            return $this->pageRepository->delete($pageId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function index(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getPagesRequestFormatter)($filters);

            return $this->pageRepository->getPages($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getSinglePage(int $pageId, array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? null;

            return $this->pageRepository->getSinglePage($pageId, $languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getForFooter(array $filters): object|false
    {
        try {
            $formatedFilters = ($this->getPagesRequestFormatter)($filters);

            return $this->pageRepository->getForFooter($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateForFooter(array $validatedData): bool
    {
        try {
            DB::beginTransaction();
            foreach ($validatedData['pages'] as $page) {
                $this->pageRepository->updateWhere(
                    ['id' => $page['id']],
                    ['is_in_footer' => $page['is_in_footer']]
                );
            }
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
