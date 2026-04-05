<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductCategory\CreateProductCategoryRequest;
use App\Http\Requests\ProductCategory\FilterProductCategoryRequest;
use App\Http\Requests\ProductCategory\UpdateProductCategoryRequest;
use App\Http\Resources\ProductCategory\FilterProductCategoryResource;
use App\Http\Resources\ProductCategory\ProductCategoryResource;
use App\Models\ProductCategory;
use App\Services\ProductCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class ProductCategoryController extends Controller
{
    public function __construct(
        public ProductCategoryService $productCategoriesService
    ) {}

    public function index(FilterProductCategoryRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $categories = $this->productCategoriesService->index($request->validated());

        if ($categories) {
            return FilterProductCategoryResource::collection($categories);
        }

        return $this->response400();
    }

    public function getForShoppingPage(FilterProductCategoryRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $categories = $this->productCategoriesService->getForShoppingPage($request->validated());

        if ($categories) {
            return FilterProductCategoryResource::collection($categories);
        }

        return $this->response400();
    }

    public function show(int $productCategoryId, FilterProductCategoryRequest $request): ProductCategoryResource|JsonResponse
    {
        $categories = $this->productCategoriesService->getProductCategory($productCategoryId, $request->validated());

        if ($categories) {
            return ProductCategoryResource::make($categories);
        }

        return $this->response400();
    }

    public function store(CreateProductCategoryRequest $request): JsonResponse
    {
        $category = $this->productCategoriesService->store($request->validated());

        if ($category) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function update(UpdateProductCategoryRequest $request, ProductCategory $category): ProductCategoryResource|JsonResponse
    {
        $category = $this->productCategoriesService->update($request->validated(), $category);

        if ($category) {
            return ProductCategoryResource::make($category);
        }

        return $this->response400();
    }

    public function destroy(ProductCategory $category): JsonResponse
    {
        $destroyedStatus = $this->productCategoriesService->destroy($category);

        if ($destroyedStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($destroyedStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }
}
