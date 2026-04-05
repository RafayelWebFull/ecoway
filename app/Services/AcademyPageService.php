<?php

namespace App\Services;

use App\Helpers\Helpers;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\AcademyPageRepositoryInterface;
use App\Repository\AcademySubPageRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class AcademyPageService extends BaseService
{
    public function __construct(
        private readonly AcademyPageRepositoryInterface $academyPageRepository,
        private readonly AcademySubPageRepositoryInterface $academySubPageRepository,
        private readonly LanguageRepository $languageRepository,
    ) {
    }

    public function store(array $data): object|false
    {
        try {
            DB::beginTransaction();
            $data['slug'] = Helpers::generateSlug(
                $this->academyPageRepository->model,
                $data['translatable_info']['en']['title']
            );
            $page = $this->academyPageRepository->create($data);


            $this->createAcademyPageTranslations($data['translatable_info'], $page);
            $this->createAcademySubPages($data['sub_pages'], $page);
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

    private function createAcademyPageTranslations(array $translatableInfo, object $page): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $page->translations()->create($data);//
        }
    }

    private function createAcademySubPages(array $data, object $page): void
    {
        foreach ($data as $item) {
            $subPage = $page->academySubPages()->create($item);
            $this->uploadFile($item['file'], $subPage->getTable(), $subPage, 'file');
        }
    }

    public function update(array $data, object $academyPage): object|false
    {
        try {
            DB::beginTransaction();
            if (isset($data['translatable_info']['en']['title'])) {
                $data['slug'] = Helpers::generateSlug(
                    $this->academyPageRepository->model,
                    $data['translatable_info']['en']['title'],
                    $academyPage->id,
                );
            }

            $academyPage->update($data);

            if (isset($data['translatable_info'])) {
                $this->updateAcademyPageTranslations(
                    $data['translatable_info'],
                    $academyPage
                );
            }

            if (isset($data['sub_pages'])) {
                $this->updateAcademySubPages($data['sub_pages'], $academyPage);
            }

            if (isset($data['deleted_sub_pages'])) {
                $this->academySubPageRepository->deleteWhereIn('id', $data['deleted_sub_pages']);
            }

            DB::commit();

            return $academyPage;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateAcademyPageTranslations(
        array $translatableInfo,
        object $academyPage): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $academyPage->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    public function show(array $data, string $academyPageSlug): object|false
    {
        try {
            return $this->academyPageRepository->getSingleManagementInformationPage(
                $academyPageSlug,
                $data['language_code']
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function index(array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? null;
            return $this->academyPageRepository->getSingleManagementInformationPages($languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(int $academyPageId): bool
    {
        try {
            DB::beginTransaction();
            $page = $this->academyPageRepository->firstWhere(['id' => $academyPageId]);
            $page->academySubPages()->each(function (object $subPage) {
                $subPage->file->delete();
                $this->deleteMedia($subPage->file->name);
            });
            $page->forceDelete();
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

    private function updateAcademySubPages(array $subPagesData, object $academyPage): void
    {
        foreach ($subPagesData as $subPageData) {
            $data['link'] = $subPageData['link'];
            if (isset($subPageData['id'])) {
                $subPage = $this->academySubPageRepository->firstWhere(['id' => $subPageData['id']]);
                $subPage->update($data);
                if (isset($subPageData['file'])) {
                    $this->updateFile($subPage, $subPageData['file'], $subPage->getTable(), $subPage->file?->name);
                }
            } else {
                $subPage = $academyPage->academySubPages()->create($subPageData);
                $this->uploadFile($subPageData['file'], $subPage->getTable(), $subPage, 'file');
            }
        }
    }
}
