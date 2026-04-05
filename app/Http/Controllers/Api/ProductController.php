<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\CreateProductRequest;
use App\Http\Requests\Product\FilterProductRequest;
use App\Http\Requests\Product\GetProductsForStockAnalyticsRequest;
use App\Http\Requests\Product\GetSingleProductForPreviewRequest;
use App\Http\Requests\Product\SingleProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\Product\FilterProductResource;
use App\Http\Resources\Product\GetProductsForStockAnalyticsResource;
use App\Http\Resources\Product\ProductResource;
use App\Http\Resources\Product\SinglePageResource;
use App\Http\Resources\Promotion\SetBundlePromotions;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\PromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly PromotionService $promotionService
    ) {}

    public function store(CreateProductRequest $request): JsonResponse|ProductResource
    {
        $product = $this->productService->store($request->validated());

        if ($product) {
            return ProductResource::make($product);
        }

        return $this->response400();
    }

    public function update(UpdateProductRequest $request, $productId): JsonResponse|ProductResource
    {
        $product = $this->productService->update($request->validated(), $productId);

        if ($product) {
            return ProductResource::make($product);
        }

        return $this->response400();
    }

    public function index(FilterProductRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->productService->index($request->validated());
        $promotionProducts = $this->promotionService->getPromotionWithProducts($request['language_code']);
        if ($promotionProducts) {
            return FilterProductResource::collection($products)->additional([
              'promotionProducts' => SetBundlePromotions::collection($promotionProducts)
            ]);
        } else if ($products){
            return FilterProductResource::collection($products);
        }

        return $this->response400();
    }

    public function show($productSlug, SingleProductRequest $request): SinglePageResource|JsonResponse
    {
        $product = $this->productService->show($productSlug, $request->validated());

        if ($product) {
            return SinglePageResource::make($product);
        }

        return $this->response400();
    }

    public function destroy(Product $product): JsonResponse
    {
        $destroyStatus = $this->productService->destroy($product);

        if ($destroyStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }


    public function getProductForPreview(GetSingleProductForPreviewRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $products = $this->productService->getSingleProductForPreview($request->validated());

        if ($products) {
            return FilterProductResource::collection($products);
        }

        return $this->response400();
    }

    public function getProductsForStockAnalyticsFilter(GetProductsForStockAnalyticsRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $products = $this->productService->getProductsForStockAnalyticsFilter($request->validated());

        if ($products) {
            return GetProductsForStockAnalyticsResource::collection($products);
        }

        return $this->response400();
    }
}
