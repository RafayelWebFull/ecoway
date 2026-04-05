<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\StockTypeEnum;
use App\Exceptions\DatabaseException;
use App\Formatters\Interfaces\GetArchivedProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\ProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\ProductRequestFormaterInterface;
use App\Helpers\Helpers;
use App\Models\Product;
use App\Repository\CartRepositoryInterface;
use App\Repository\FileRepositoryInterface;
use App\Repository\LanguageRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\ProductRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class ProductService extends BaseService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ProductColorRepositoryInterface $productColorRepository,
        private readonly LanguageRepositoryInterface $languageRepository,
        private readonly ProductRequestFormaterInterface $productRequestFormater,
        private readonly ProductFilterRequestFormatterInterface $productFilterRequestFormatter,
        private readonly GetArchivedProductFilterRequestFormatterInterface $getArchivedProductFilterRequestFormatter,
        private readonly StockRepositoryInterface $stockRepository,
        private readonly FileRepositoryInterface $fileRepository,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly AccountActivityService $accountActivityService,
    ) {}

    public function index(array $filters)
    {
        $formatedFilters = ($this->productRequestFormater)($filters);

        return $this->productRepository->filterProducts($formatedFilters);
    }

    public function store(array $validatedData): object|bool
    {
        try {
            DB::beginTransaction();
            $product = $this->createProductBasicInfo($validatedData['basic_info'], $validatedData['translatable_info']);
            $this->createProductTranslatableInfo($validatedData['translatable_info'], $product);
            $this->createProductColorInfo($validatedData['color_info'], $product);
            $this->accountActivityService->createUpdateProductActivity(
                AccountActivityTrackingTypeEnum::CREATE_PRODUCT->value,
                $product,
            );
            DB::commit();

            return $product;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function createProductBasicInfo(array $productBasicInfo, array $translatableInfo): object
    {
        $productBasicInfo['slug'] = Helpers::generateSlug($this->productRepository->model, $translatableInfo['en']['name']);
        $product = $this->productRepository->create($productBasicInfo);

        if (! empty($productBasicInfo['product_category_ids'])) {
            $product->productCategories()->sync($productBasicInfo['product_category_ids']);
        }

        if (! empty($productBasicInfo['related_products'])) {
            $product->relatedProducts()->sync($productBasicInfo['related_products']);
        }

        return $product;
    }

    private function createProductTranslatableInfo(array $translatableInfo, object $product): void
    {
        if (! empty($translatableInfo)) {
            foreach ($translatableInfo as $lang => $data) {
                $langId = $this->languageRepository->firstWhere(['locale' => $lang])->id;
                $data['language_id'] = $langId;
                $product->translations()->create($data);
            }
        }
    }

    private function createProductColorInfo(array $colorInfo, object $product): void
    {
        if (! empty($colorInfo)) {
            foreach ($colorInfo as $data) {
                $productColor = $product->colors()->create($data);
                $this->uploadColorInfoFiles($data['images'], $productColor);
                $this->createProductColorTranslatableInfo($data['translatable_info'], $productColor);
                $this->accountActivityService->createAddColorToProductActivity($product, $productColor);
                $this->stockRepository->create(['type' => StockTypeEnum::GENERAL->value, 'product_color_id' => $productColor->id]);
            }
        }
    }

    private function uploadColorInfoFiles(mixed $files, object $productColor): void
    {
        $tableName = $productColor->getTable();

        if (empty($files)) {
            return;
        }

        foreach ($files as $file) {
            $fileId = $file['id'] ?? null;
            $priorityStatus = $file['priority_status'] ?? null;
            $fileData = $file['file'] ?? null;

            if ($fileId) {
                if ($priorityStatus !== null) {
                    $this->fileRepository->updateWhere(
                        ['id' => $fileId],
                        ['priority_status' => $priorityStatus]
                    );
                }
                if ($fileData) {
                    $oldFile = $this->fileRepository->firstWhere(['id' => $fileId])->name ?? null;
                    $this->updateFile($productColor, $fileData, $tableName, $oldFile, 'files', $fileId);
                }
            } elseif ($fileData) {
                $this->uploadFile($fileData, $tableName, $productColor, 'files', $priorityStatus);
            }
        }
    }

    private function createProductColorTranslatableInfo(array $translatableInfo, object $productColor): void
    {
        if (! empty($translatableInfo)) {
            foreach ($translatableInfo as $lang => $data) {
                $langId = $this->languageRepository->firstWhere(['locale' => $lang])->id;
                $data['language_id'] = $langId;
                $productColor->translations()->create($data);
            }
        }
    }

    public function generateUniqueCode(): string
    {
        $code = Str::random(7);
        if ($this->productColorRepository->isCodeExists("#$code")) {
            return $this->generateUniqueCode();
        }

        return "#$code";
    }

    public function show(string $productSlug, array $filters)
    {
        $formatedFilters = ($this->productRequestFormater)($filters);

        $user = auth()->guard('api')->user() ?? null;
        $product = $this->productRepository->getSingleProduct($productSlug, $formatedFilters);
        $query = null;
        if($user) {
            $query = $this->productRepository->getPromotionForProducts($user);
        };

        $product['specific_color'] = $this->productColorRepository->getSpecificColor($formatedFilters, $query);

        return $product;
    }

    public function destroy(Product $product): int
    {
        try {
            $this->productRepository->forceDeleteProduct($product);

        } catch (DatabaseException $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return ResponseAlias::HTTP_BAD_REQUEST;
        }

        return ResponseAlias::HTTP_OK;
    }

    public function getProductsForAdmin(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->productFilterRequestFormatter)($filters);

            return $this->productColorRepository->getProductsForAdmin($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateProductColor(array $data): object|false
    {
        try {
            $productColor = $this->productColorRepository->find($data['product_color_id']);
            DB::beginTransaction();
            $productColor->update($data);

            if(isset($data['is_available'])){
                $this->removeFromCarts($data['product_color_id'], $data['is_available']);
            }

            DB::commit();

            return $productColor->refresh();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

        }

        return false;
    }

    public function archiveProductColor(array $filters): bool
    {
        try {
            if ($filters['is_select_all']) {
                $formatedFilters = ($this->productFilterRequestFormatter)($filters);
                $productColorIds = $this->productColorRepository->getSelectedProductColorsForArchive($formatedFilters);
                if (isset($filters['product_color_without_ids'])) {
                    $productColorIds = array_diff($productColorIds, $filters['product_color_without_ids']);
                }
            } else {
                $productColorIds = $filters['product_color_ids'];
            }

            DB::beginTransaction();
            foreach ($productColorIds as $productColorId) {
                $productColor = $this->productColorRepository->find($productColorId);
                $this->accountActivityService->createUpdateProductColorActivation(AccountActivityTrackingTypeEnum::ARCHIVE_PRODUCT->value, $productColor);
            }
            $this->productColorRepository->archiveProductColor($productColorIds);
            $this->stockRepository->deleteWhereIn('product_color_id', $productColorIds);
            $this->cartRepository->deleteWhereIn('product_color_id', $productColorIds);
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

    public function getArchivedProducts(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getArchivedProductFilterRequestFormatter)($filters);

            return $this->productColorRepository->getArchivedProducts($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function restoreProductColor(array $filters): bool
    {
        try {
            $productColorIds = $this->getProductsForAction($filters);
            DB::beginTransaction();
            $this->productColorRepository->restoreProductColor($productColorIds);
            $this->stockRepository->restoreProductColorStock($productColorIds);
            foreach ($productColorIds as $productColorId) {
                $productColor = $this->productColorRepository->find($productColorId);
                $this->accountActivityService->createUpdateProductColorActivation(
                    AccountActivityTrackingTypeEnum::RESTORE_ARCHIVE_PRODUCT->value,
                    $productColor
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

    public function deleteProductColor(array $filters): bool
    {
        try {
            $productColorIds = $this->getProductsForAction($filters);
            DB::beginTransaction();
            $this->productColorRepository->deleteProductColor($productColorIds);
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

    public function update(array $validatedData, int $productId): object|false
    {
        try {
            $product = $this->productRepository->find($productId);
            $basicInfo = $validatedData['basic_info'] ?? [];
            $translatableInfo = $validatedData['translatable_info'] ?? [];
            $colorInfo = $validatedData['color_info'] ?? [];
            $deletedFiles = $validatedData['deleted_files'] ?? [];
            DB::beginTransaction();
            if (! empty($basicInfo)) {
                $this->updateBasicInfo($basicInfo, $translatableInfo, $product);
            }

            if (! empty($translatableInfo)) {
                $this->updateProductTranslatableInfo($translatableInfo, $product);
            }

            if (! empty($colorInfo)) {
                $this->updateProductColorInfo($colorInfo, $product);
            }

            if (! empty($deletedFiles)) {
                $this->deleteFiles($deletedFiles);
            }
            $this->accountActivityService->createUpdateProductActivity(
                AccountActivityTrackingTypeEnum::UPDATE_PRODUCT->value,
                $product
            );
            DB::commit();

            return $product;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function updateBasicInfo(array $basicInfo, array $translatableInfo, object $product): void
    {
        if (! empty($translatableInfo['en']['name'])) {
            $basicInfo['slug'] = Helpers::generateSlug(
                $this->productRepository->model,
                $translatableInfo['en']['name'],
                $product->id,
            );
        }

        $product->update($basicInfo);

        if (! empty($basicInfo['product_category_ids'])) {
            $product->productCategories()->sync($basicInfo['product_category_ids']);
        }

        if (! empty($basicInfo['related_products'])) {
            $product->relatedProducts()->sync($basicInfo['related_products']);
        }

        if (isset($basicInfo['is_available'])) {
            $this->accountActivityService->createChangeProductStatusActivity(
                AccountActivityTrackingTypeEnum::CHANGE_PRODUCT_AVAILABILITY_STATUS->value,
                $product,
                $basicInfo['is_available'],
            );
        }
    }

    private function updateProductTranslatableInfo(array $translatableInfo, object $product): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $product->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    private function updateProductColorInfo(array $colorInfo, object $product): void
    {
        foreach ($colorInfo as $data) {
            if (isset($data['id'])) {
                $productColor = $this->productColorRepository->find($data['id']);
                $productColor->update($data);
                if (! empty($data['images'])) {
                    $this->uploadColorInfoFiles($data['images'], $productColor);
                }
                if (! empty($data['translatable_info'])) {
                    $this->updateProductColorTranslatableInfo($data['translatable_info'], $productColor);
                }
            } else {
                $productColor = $product->colors()->create($data);
                if (! empty($data['images'])) {
                    $this->uploadColorInfoFiles($data['images'], $productColor);
                }
                $this->createProductColorTranslatableInfo($data['translatable_info'], $productColor);
                $this->stockRepository->create(['type' => StockTypeEnum::GENERAL->value, 'product_color_id' => $productColor->id]);
            }
        }
    }

    private function updateProductColorTranslatableInfo(array $translatableInfo, object $productColor): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $data['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $productColor->translations()->updateOrCreate([
                'language_id' => $data['language_id'],
            ], $data);
        }
    }

    public function getProductsForAction(array $filters): array
    {
        if (! $filters['is_select_all']) {
            return $filters['product_color_ids'];
        }
        $formatedFilters = ($this->getArchivedProductFilterRequestFormatter)($filters);
        $productColorIds = $this->productColorRepository->getArchivedProductsForAction($formatedFilters);
        if (isset($filters['product_color_without_ids'])) {
            $productColorIds = array_diff($productColorIds, $filters['product_color_without_ids']);
        }

        return $productColorIds;
    }

    public function getForCreateProducts(array $filters): object|false
    {
        try {
            $languageCode = $filters['language_code'];
            $numberOrName = $filters['code_or_name'];

            return $this->productColorRepository->getForCreateProducts($languageCode, $numberOrName);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getSingleProductForUpdate(int $productId): object|false
    {
        try {
            return $this->productRepository->find($productId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function deleteFiles(array $fileIds): void
    {
        foreach ($fileIds as $fileId) {
            $file = $this->fileRepository->find($fileId);
            $fileName = $file->name;
            $file->delete();
            $this->deleteMedia($fileName);
        }
    }

    public function getSingleProductForPreview(array $filters): object|false
    {
        try {
            $productIds = $filters['product_ids'] ?? [];

            return $this->productRepository->getProductsForPreview($productIds);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getProductsForStockAnalyticsFilter(array $filters): object|false
    {
        try {
            $languageCode = $filters['language_code'];

            return $this->productColorRepository->getProductsForStockAnalyticsFilter($languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function removeFromCarts(int $productColorId, bool $isAvailable): void
    {
        if (! $isAvailable) {
            $this->cartRepository->deleteByProductColorId($productColorId);
        }
    }
}
