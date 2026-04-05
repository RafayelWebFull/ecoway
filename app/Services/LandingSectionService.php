<?php

namespace App\Services;

use App\Repository\LandingSectionRepositoryInterface;
use App\Repository\LandingSubSectionRepositoryInterface;
use App\Repository\LanguageRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class LandingSectionService extends BaseService
{
    public function __construct(
        protected readonly LandingSectionRepositoryInterface $landingSectionRepository,
        protected readonly LandingSubSectionRepositoryInterface $landingSubSectionRepository,
        protected readonly LanguageRepositoryInterface $languageRepository,
    ) {}

    public function update(array $data, int $sectionId): bool
    {
        try {
            $section = $this->landingSectionRepository->find($sectionId);

            DB::beginTransaction();

            if (isset($data['translatable_info'])) {
                $this->updateSectionTranslations($data['translatable_info'], $section);
            }

            if (isset($data['subsections'])) {
                $this->processSubsections($data['subsections']);
            }

            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating section', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function processSubsections(array $subsections): void
    {
        foreach ($subsections as $subsectionData) {
            $subsection = $this->landingSubSectionRepository->find($subsectionData['id']);

            if (isset($subsectionData['translatable_info'])) {
                $this->updateSectionTranslations($subsectionData['translatable_info'], $subsection);
            }

            if (isset($subsectionData['files'])) {
                $this->uploadFiles($subsectionData['files'], $subsection);
            }

            if (isset($subsectionData['active_file_id'])) {
                $this->setActiveFile($subsection, $subsectionData['active_file_id']);
            }

            if (isset($subsectionData['deleted_files'])) {
                $this->deleteFiles($subsection, $subsectionData['deleted_files']);
            }
        }
    }

    private function uploadFiles(array $files, $subsection): void
    {
        $tableName = $this->landingSectionRepository->getTableName();
        foreach ($files as $file) {
            $this->uploadFile($file, $tableName, $subsection, 'files');
        }
    }

    private function setActiveFile($subsection, int $activeFileId): void
    {
        // Activate the specified file
        $subsection->files()
            ->where('id', $activeFileId)
            ->update(['is_active' => true]);

        // Deactivate all other files
        $subsection->files()
            ->where('id', '!=', $activeFileId)
            ->update(['is_active' => false]);
    }

    private function deleteFiles($subsection, array $deletedFileIds): void
    {
        $subsection->files()
            ->whereIn('id', $deletedFileIds)
            ->delete();
    }


    private function updateSectionTranslations(array $translatableInfo, object $section): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $section->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    public function index(array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? null;

            return $this->landingSectionRepository->getSectionsForUpdate($languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getForLanding(array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? 'en';

            return $this->landingSectionRepository->getForLanding($languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
