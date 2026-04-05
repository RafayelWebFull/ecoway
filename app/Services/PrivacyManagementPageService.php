<?php

namespace App\Services;

use App\Repository\Eloquent\LanguageRepository;
use App\Repository\PrivacyManagementPageRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class PrivacyManagementPageService
{
    public function __construct(
        private PrivacyManagementPageRepositoryInterface $privacyManagementPageRepository,
        private LanguageRepository $languageRepository,
    ) {}

    public function getPages(array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? null;

            return $this->privacyManagementPageRepository->getPages($languageCode);
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function update(array $data): bool
    {
        try {
            DB::beginTransaction();

            foreach ($data['pages'] as $pageData) {
                $page = $this->privacyManagementPageRepository->find($pageData['id']);
                $this->updatePrivacyManagementTranslations($page, $pageData['translatable_info']);
            }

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

    private function updatePrivacyManagementTranslations(object $page, array $translations): void
    {
        foreach ($translations as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $page->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }
}
