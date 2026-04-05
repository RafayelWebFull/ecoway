<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Promotion\PromotionIndexRequest;
use App\Http\Requests\Admin\Promotion\PromotionProductRequest;
use App\Http\Requests\Admin\Promotion\PromotionUpdateRequest;
use App\Http\Resources\Product\GetProductsForUpdateOrderResource;
use App\Http\Resources\Promotion\SetBundlePromotions;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Admin\Promotion\PromotionRequest;
use App\Http\Requests\Admin\Promotion\PromotionPreviewRequest;
use App\Http\Requests\Admin\Promotion\PromotionApplyRequest;
use App\Http\Resources\Promotion\PromotionResource;
use App\Services\PromotionService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PromotionController extends Controller
{
    public function __construct(
        private readonly PromotionService $promotionService
    ) {}

    public function index(PromotionIndexRequest $request): JsonResponse
    {
        $promotions = $this->promotionService->getAll($request->validated());

        if ($promotions) {
            return PromotionResource::collection($promotions)->response();
        }

        return $this->response200();
    }

    public function store(PromotionRequest $request): JsonResponse
    {
        $promotion = $this->promotionService->create($request->validated());

        if ($promotion) {
            return PromotionResource::make($promotion)->response();

        }

        return $this->response400();
    }

    public function show(int $id): JsonResponse
    {
        $promotion = $this->promotionService->getPromotionById($id);

        if ($promotion) {
            return PromotionResource::make($promotion)->response();
        }

        return $this->response400();
    }

    public function update(PromotionUpdateRequest $request, int $id): JsonResponse
    {
        $promotion = $this->promotionService->update($id, $request->validated());

        if ($promotion) {
            return PromotionResource::make($promotion)->response();
        }

        return $this->response400();
    }

    public function destroy(int $id): JsonResponse
    {
        $deleted = $this->promotionService->delete($id);

        if ($deleted) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function preview(PromotionPreviewRequest $request): JsonResponse
    {
        $preview = $this->promotionService->preview($request->validated());

        if ($preview) {
            return PromotionResource::make($preview)->response();
        }

        return $this->response400();
    }

    public function apply(PromotionApplyRequest $request): JsonResponse
    {
        $applied = $this->promotionService->apply($request->validated());

        if ($applied) {
            return $this->response200();
        }

        return $this->response400();
    }
    public function searchProduct(PromotionProductRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $products = $this->promotionService->getProductsForUpdateOrder($request->validated());

        if ($products) {
            return GetProductsForUpdateOrderResource::collection($products);
        }

        return $this->response400();
    }
}
