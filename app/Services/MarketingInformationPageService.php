<?php

namespace App\Services;

use App\Helpers\Helpers;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\MarketingInformationPageRepositoryInterface;
use App\Repository\MarketingInformationSubPageRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class MarketingInformationPageService extends BaseService
{
    public function __construct(
        private readonly MarketingInformationPageRepositoryInterface $marketingInformationPageRepository,
        private readonly MarketingInformationSubPageRepositoryInterface $marketingInfoSubPageRepository,
        private readonly LanguageRepository $languageRepository,
    ) {
    }

    public function store(array $data): object|false
    {
        try {
            DB::beginTransaction();
            $data['slug'] = Helpers::generateSlug(
                $this->marketingInformationPageRepository->model,
                $data['translatable_info']['en']['title']
            );
            $page = $this->marketingInformationPageRepository->create($data);
            $this->createMarketingInformationPageTranslations($data['translatable_info'], $page);
            $this->createMarketingInformationSubPages($data['sub_pages'], $page);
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

    private function createMarketingInformationPageTranslations(array $translatableInfo, object $page): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $page->translations()->create($data);
        }
    }

    private function createMarketingInformationSubPages(array $data, object $page): void
    {
        foreach ($data as $item) {
            $subPage = $page->marketingInfSubPages()->create($item);
            $this->uploadFile($item['file'], $subPage->getTable(), $subPage, 'file');
        }
    }

    public function update(array $data, object $marketingInformationPage): object|false
    {
        try {
            DB::beginTransaction();
            if (isset($data['translatable_info']['en']['title'])) {
                $data['slug'] = Helpers::generateSlug(
                    $this->marketingInformationPageRepository->model,
                    $data['translatable_info']['en']['title'],
                    $marketingInformationPage->id,
                );
            }

            $marketingInformationPage->update($data);

            if (isset($data['translatable_info'])) {
                $this->updateMarketingInformationPageTranslations(
                    $data['translatable_info'],
                    $marketingInformationPage
                );
            }

            if (isset($data['sub_pages'])) {
                $this->updateMarketingInformationSubPages($data['sub_pages'], $marketingInformationPage);
            }

            if (isset($data['deleted_sub_pages'])) {
                $this->marketingInfoSubPageRepository->deleteWhereIn('id', $data['deleted_sub_pages']);
            }

            DB::commit();

            return $marketingInformationPage;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateMarketingInformationPageTranslations(
        array $translatableInfo,
        object $marketingInformationPage): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $marketingInformationPage->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    public function show(array $data, string $marketingInformationPageSlug): object|false
    {
        try {
            return $this->marketingInformationPageRepository->getSingleManagementInformationPage(
                $marketingInformationPageSlug,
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
            return $this->marketingInformationPageRepository->getSingleManagementInformationPages($languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(int $marketingInformationPageId): bool
    {
        try {
            DB::beginTransaction();
            $page = $this->marketingInformationPageRepository->firstWhere(['id' => $marketingInformationPageId]);
            $page->marketingInfSubPages()->each(function (object $subPage) {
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

    private function updateMarketingInformationSubPages(array $subPagesData, object $marketingInformationPage): void
    {
        foreach ($subPagesData as $subPageData) {
            $data['link'] = $subPageData['link'];
            if (isset($subPageData['id'])) {
                $subPage = $this->marketingInfoSubPageRepository->firstWhere(['id' => $subPageData['id']]);
                $subPage->update($data);
                if (isset($subPageData['file'])) {
                    $this->updateFile($subPage, $subPageData['file'], $subPage->getTable(), $subPage->file?->name);
                }
            } else {
                $subPage = $marketingInformationPage->marketingInfSubPages()->create($subPageData);
                $this->uploadFile($subPageData['file'], $subPage->getTable(), $subPage, 'file');
            }
        }
    }
}
