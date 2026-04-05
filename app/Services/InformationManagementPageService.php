<?php

namespace App\Services;

use App\Helpers\Helpers;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\InformationManagementPageRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class InformationManagementPageService
{
    public function __construct(
        private InformationManagementPageRepositoryInterface $informationManagementPageRepository,
        private LanguageRepository $languageRepository,
    ) {}

    public function store(array $data): object|false
    {
        try {
            DB::beginTransaction();
            $data['slug'] = Helpers::generateSlug(
                $this->informationManagementPageRepository->model,
                $data['translatable_info']['en']['title']
            );
            $page = $this->informationManagementPageRepository->create($data);
            $this->createInformationManagementPageTranslations($data['translatable_info'], $page);
            DB::commit();

            return $page;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createInformationManagementPageTranslations(array $translatableInfo, object $page): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $page->translations()->create($data);
        }
    }

    public function update(array $data, object $informationManagementPage): object|false
    {
        try {
            DB::beginTransaction();
            if (isset($data['translatable_info']['en']['title'])) {
                $data['slug'] = Helpers::generateSlug(
                    $this->informationManagementPageRepository->model,
                    $data['translatable_info']['en']['title'],
                    $informationManagementPage->id,
                );
            }

            $informationManagementPage->update($data);

            if (isset($data['translatable_info'])) {
                $this->updateInformationManagementPageTranslations(
                    $data['translatable_info'],
                    $informationManagementPage
                );
            }

            DB::commit();

            return $informationManagementPage;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateInformationManagementPageTranslations(
        array $translatableInfo,
        object $informationManagementPage): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $informationManagementPage->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    public function index(): object|false
    {
        try {
            return $this->informationManagementPageRepository->getInformationManagementPages();
        } catch (Exception $e) {

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function show(string $informationManagementPageSlug, array $data): object|false
    {
        try {
            return $this->informationManagementPageRepository->getSingleInformationManagementPage(
                $informationManagementPageSlug,
                $data
            );
        } catch (Exception $e) {

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(int $informationManagementPageId): int
    {
        try {
            DB::beginTransaction();
            $this->informationManagementPageRepository->firstWhere(['id' => $informationManagementPageId])
                ->forceDelete();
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
