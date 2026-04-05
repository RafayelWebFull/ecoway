<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Formatters\Interfaces\ProductCategoryRequestFormatterInterface;
use App\Helpers\Helpers;
use App\Models\ProductCategory;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\ProductCategoryRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class ProductCategoryService
{
    public function __construct(
        private ProductCategoryRepositoryInterface $productCategoriesRepository,
        private LanguageRepository $languageRepository,
        private ProductCategoryRequestFormatterInterface $productRequestFormatter,
        private AccountActivityService $accountActivityService,
    ) {}

    public function index(array $filters): object|bool
    {
        try {
            $formatedFilters = ($this->productRequestFormatter)($filters);

            return $this->productCategoriesRepository->filterCategories($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function getForShoppingPage(array $filters): object|bool
    {
        try {
            $formatedFilters = ($this->productRequestFormatter)($filters);

            return $this->productCategoriesRepository->getForShoppingPage($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function store(array $data): bool
    {
        try {
            DB::beginTransaction();
            foreach ($data['categories'] as $categoryData) {
                $categoryData['slug'] = Helpers::generateSlug($this->productCategoriesRepository->model, $categoryData['translatable_info']['en']['name']);
                $category = $this->productCategoriesRepository->create($categoryData);
                $this->createProductCategoryTranslatableInfo($categoryData['translatable_info'], $category);
                $this->accountActivityService->createProductCategoryActivity(AccountActivityTrackingTypeEnum::CREATE_CATEGORY->value, $category);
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

    public function update(array $data, ProductCategory $category): object|bool
    {
        try {
            DB::beginTransaction();
            $category->update($data);
            if (isset($data['translatable_info'])) {
                $this->updateProductCategoryTranslatableInfo($data['translatable_info'], $category);
            }
            if (isset($data['is_active']) && $data['is_active']) {
                $this->accountActivityService->createProductCategoryActivity(AccountActivityTrackingTypeEnum::UPDATE_BRAND_STATUS->value, $category);
            }
            DB::commit();

            return $category;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function destroy(ProductCategory $category): int
    {
        try {
            if (! $category->products->isEmpty()) {
                return ResponseAlias::HTTP_CONFLICT;
            }
            DB::beginTransaction();
            $category->forceDelete();
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return ResponseAlias::HTTP_BAD_REQUEST;
        }
    }

    private function createProductCategoryTranslatableInfo(array $translatableInfo, object $category): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $category->translations()->create($data);
        }
    }

    private function updateProductCategoryTranslatableInfo(array $translatable_info, ProductCategory $category): void
    {
        foreach ($translatable_info as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $category->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    public function getProductCategory(int $productCategoryId, $filters): object|false
    {
        try {
            $formatedFilters = ($this->productRequestFormatter)($filters);

            return $this->productCategoriesRepository->getProductCategory($productCategoryId, $formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
