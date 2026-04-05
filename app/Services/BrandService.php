<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Formatters\Interfaces\BrandRequestFormatterInterface;
use App\Helpers\Helpers;
use App\Repository\BrandRepositoryInterface;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class BrandService extends BaseService
{
    public function __construct(
        protected readonly BrandRepositoryInterface $brandRepository,
        protected readonly UserRepositoryInterface $userRepository,
        protected readonly LanguageRepository $languageRepository,
        protected readonly BrandRequestFormatterInterface $brandRequestFormatter,
        protected readonly AccountActivityService $accountActivityService,
    ) {}

    public function index(array $filters): object|bool
    {
        try {
            $formatedFilters = ($this->brandRequestFormatter)($filters);

            return $this->brandRepository->filterBrands($formatedFilters);
        } catch (Exception $e) {

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function store(array $validatedData): bool
    {
        try {
            DB::beginTransaction();
            $tableName = $this->brandRepository->getTableName();
            $lastPriorityStatus = $this->brandRepository->getBrandOrderByPriorityStatus()->priority_status;
            foreach ($validatedData['brands'] as $key => $data) {
                $data['slug'] = Helpers::generateSlug($this->brandRepository->model, $data['translatable_info']['en']['name']);
                $data['priority_status'] = (int) $lastPriorityStatus + ($key + 1);
                $brand = $this->brandRepository->create($data);
                $this->uploadFile($data['image'], $tableName, $brand, 'file');
                $this->createBrandTranslatableInfo($data['translatable_info'], $brand);
                $this->accountActivityService->createBrandActivity(AccountActivityTrackingTypeEnum::CREATE_BRAND->value, $brand);
            }
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function update(array $data, object $brand): object|bool
    {
        try {
            DB::beginTransaction();
            $brand->update($data);
            if (isset($data['translatable_info'])) {
                $this->updateBrandTranslatableInfo($data['translatable_info'], $brand);
            }

            if (isset($data['image'])) {
                if (isset($brand->file->name)) {
                    $this->updateFile($brand, $data['image'], $brand->getTable(), $brand->file->name);
                } else {
                    $this->uploadFile($data['image'], $brand->getTable(), $brand, 'file');
                }
            }

            if (isset($data['is_active']) && $data['is_active']) {
                $this->accountActivityService->createBrandActivity(AccountActivityTrackingTypeEnum::UPDATE_BRAND_STATUS->value, $brand);
            }
            DB::commit();

            return $brand->refresh();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function createBrandTranslatableInfo(array $translatableInfo, object $brand): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $brand->translations()->create($data);
        }
    }

    private function updateBrandTranslatableInfo(array $translatableInfo, object $brand): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $brand->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    public function destroy(object $brand): int
    {
        try {
            if (! $brand->products->isEmpty()) {
                return ResponseAlias::HTTP_CONFLICT;
            }
            DB::beginTransaction();
            $brand->forceDelete();
            DB::commit();
            $this->deleteMedia($brand->file->name);

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return ResponseAlias::HTTP_BAD_REQUEST;
        }
    }

    public function updatePriorityStatus(array $priorityStatuses): bool
    {
        try {
            DB::beginTransaction();
            foreach ($priorityStatuses['priority_statuses'] as $priorityStatus) {
                $this->brandRepository->updateWhere(
                    ['id' => $priorityStatus['brand_id']],
                    ['priority_status' => $priorityStatus['priority_status']]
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

    public function getSingleBrand(int $brandId, array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? null;

            return $this->brandRepository->getSingleBrand($brandId, $languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
