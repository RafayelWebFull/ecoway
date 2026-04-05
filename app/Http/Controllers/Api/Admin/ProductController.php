<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Product\ArchiveProductColorRequest;
use App\Http\Requests\Admin\Product\GetArchivedProductRequest;
use App\Http\Requests\Admin\Product\GetForCreateProductRequest;
use App\Http\Requests\Admin\Product\OrderFilterRequest;
use App\Http\Requests\Admin\Product\RestoreOrDeleteProductColorRequest;
use App\Http\Requests\Admin\Product\UpdateProductRequest;
use App\Http\Requests\Product\GetSingleProductForPreviewRequest;
use App\Http\Resources\Product\FilterProductResource;
use App\Http\Resources\Product\GetArchivedProductResource;
use App\Http\Resources\Product\GetForCreateProductResource;
use App\Http\Resources\Product\GetProductsForAdminResource;
use App\Http\Resources\Product\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(OrderFilterRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->productService->getProductsForAdmin($request->validated());

        if ($products) {
            return GetProductsForAdminResource::collection($products);
        }

        return $this->response400();
    }

    public function updateProductColor(UpdateProductRequest $request): JsonResponse|GetProductsForAdminResource
    {
        $product = $this->productService->updateProductColor($request->validated());

        if ($product) {
            return GetProductsForAdminResource::make($product);
        }

        return $this->response400();
    }

    public function archiveProductColor(ArchiveProductColorRequest $request): JsonResponse
    {
        $isArchived = $this->productService->archiveProductColor($request->validated());

        if ($isArchived) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getArchivedProducts(GetArchivedProductRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $archivedProducts = $this->productService->getArchivedProducts($request->validated());

        if ($archivedProducts) {
            return GetArchivedProductResource::collection($archivedProducts);
        }

        return $this->response400();
    }

    public function restoreProductColor(RestoreOrDeleteProductColorRequest $request): JsonResponse
    {
        $isRestored = $this->productService->restoreProductColor($request->validated());

        if ($isRestored) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function deleteProductColor(RestoreOrDeleteProductColorRequest $request): JsonResponse
    {
        $isDeleted = $this->productService->deleteProductColor($request->validated());

        if ($isDeleted) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getForCreateProducts(GetForCreateProductRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->productService->getForCreateProducts($request->validated());

        if ($products) {
            return GetForCreateProductResource::collection($products);
        }

        return $this->response400();
    }

    public function getSingleProductForUpdate(int $productId): JsonResponse|ProductResource
    {
        $product = $this->productService->getSingleProductForUpdate($productId);

        if ($product) {
            return ProductResource::make($product);
        }

        return $this->response400();
    }
}
