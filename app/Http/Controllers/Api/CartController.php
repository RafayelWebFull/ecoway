<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\CheckQuantityRequest;
use App\Http\Requests\Cart\CreateCartRequest;
use App\Http\Requests\Cart\GetCartRequest;
use App\Http\Resources\Cart\CartResource;
use App\Http\Resources\Cart\CheckQuantityResource;
use App\Models\Cart;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class CartController extends Controller
{
    public function __construct(
        protected readonly CartService $cartService
    ) {}

    public function createOrUpdate(CreateCartRequest $request): JsonResponse
    {
        $createStatus = $this->cartService->createOrUpdate($request->validated());

        if ($createStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($createStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function checkQuantity(CheckQuantityRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $productList = $this->cartService->checkQuantity($request->validated());

        if ($productList) {
            return CheckQuantityResource::collection($productList);
        }

        return $this->response400();
    }

    public function index(GetCartRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $cart = $this->cartService->getUserCart($request->validated());

        if ($cart) {
            return CartResource::collection($cart);
        }

        return $this->response400();
    }

    public function destroy(Cart $cart): JsonResponse
    {
        $destroyStatus = $this->cartService->destroy($cart);

        if ($destroyStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($destroyStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }
}
