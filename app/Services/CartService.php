<?php

namespace App\Services;

use App\Enums\StockTypeEnum;
use App\Exceptions\DatabaseException;
use App\Formatters\Interfaces\CartRequestFormatterInterface;
use App\Models\Cart;
use App\Repository\CartRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class CartService
{
    public function __construct(
        protected CartRepositoryInterface $cartRepository,
        protected CartRequestFormatterInterface $cartRequestFormater,
        protected ProductColorRepositoryInterface $productColorRepository,
        protected StockRepositoryInterface $stockRepository,
        protected UserProductColorAvailabilityRepositoryInterface $userProductColorAvailabilityRepository,
    ) {}

    public function createOrUpdate(array $validatedData): int
    {
        try {
            $formatedData = ($this->cartRequestFormater)($validatedData);
            $productColorId = $formatedData->getProductColorId();
            $promotionId = $formatedData->getPromotionId();
            $quantity = $formatedData->getQuantity();
            $setQuantity = $formatedData->getSetQuantity();
            $productColorIds = $formatedData->getProductColorIds();
            $userId = auth()->id();

            if(isset($productColorIds)) {
                foreach ($productColorIds as $item) {
                    $productColorData = $this->getAndCheckProductColorAvailabilityForUser(
                        $userId,
                        $item['id'],
                        $setQuantity,
                        $item['promotion_id']
                    );
                    $this->cartRepository->createOrUpdate(
                        $productColorData['searchAttributes'],
                        $productColorData['data']
                    );
                }
            }
            $productColorData = $this->getAndCheckProductColorAvailabilityForUser($userId, $productColorId, $quantity, $promotionId);
            DB::beginTransaction();
            $this->cartRepository->createOrUpdate($productColorData['searchAttributes'], $productColorData['data']);
            DB::commit();

        } catch (DatabaseException $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return ResponseAlias::HTTP_BAD_REQUEST;
        }

        return ResponseAlias::HTTP_OK;
    }

    public function getUserCart(array $filters): object|false
    {
        try {
            $formatedData = ($this->cartRequestFormater)($filters);

            return $this->cartRepository->getUserCart(auth()->user(), $formatedData);
        } catch (DatabaseException $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * @return array<
     *     array{
     *      product_color_id: integer,
     *      quantity: integer,
     *      status: boolean
     *    }
     * > $cart
     *
     *@var array<
     *   array{
     *     product_color_id: integer,
     *     quantity: integer,
     *   }
     * > $validatedData
     */
    public function checkQuantity(array $validatedData): array|false
    {
        try {
            $cart = $validatedData['cart'];
            $userId = auth()->id();

            foreach ($cart as &$product) {
                $product['status'] = true;

                $productColor = $this->getProductColor($product['product_color_id']);
                if (! $productColor) {
                    $product['status'] = false;

                    continue;
                }

                $productColorStock = $this->getProductColorStock($productColor->id);
                $userProductColorAvailability = $this->getUserProductColorAvailability($userId, $productColor->id);

                $availability = $this->calculateAvailability($productColorStock, $productColor, $userProductColorAvailability);
                if (
                    ($product['quantity'] > ($productColorStock->count ?? 0)) ||
                    ($product['quantity'] > ($productColor->available_quantity ?? 0) && $product['quantity'] > ($productColor->available_gft ?? 0)) ||
                    ($availability < $product['quantity'])
                ) {
                    $product['status'] = false;
                    $product['available'] = $availability;
                }
            }

            return $cart;
        } catch (DatabaseException $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(Cart $cart): int
    {
        try {
            $this->cartRepository->forceDeleteCart($cart);

        } catch (DatabaseException $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return ResponseAlias::HTTP_BAD_REQUEST;
        }

        return ResponseAlias::HTTP_OK;
    }

    private function getProductColor(int $productColorId)
    {
        return $this->productColorRepository->firstWhere(['id' => $productColorId]);
    }

    private function getProductColorStock(int $productColorId)
    {
        return $this->stockRepository->firstWhere([
            'product_color_id' => $productColorId,
            'type' => StockTypeEnum::STORE->value,
        ]);
    }

    private function getUserProductColorAvailability(int $userId, int $productColorId)
    {
        return $this->userProductColorAvailabilityRepository->firstWhere([
            'user_id' => $userId,
            'product_color_id' => $productColorId,
        ]);
    }

    private function calculateAvailability($productColorStock, $productColor, $userProductColorAvailability)
    {
        return max(
            min($productColorStock->count ?? 0, ($userProductColorAvailability->quantity ?? $productColor->available_quantity)),
            min($productColorStock->count ?? 0, ($userProductColorAvailability->gft_quantity ?? $productColor->available_gft))
        );
    }

    public function getAndCheckProductColorAvailabilityForUser(int $userId, int $productColorId, int $quantity, int $promotionId = null)
    {
        $productColor = $this->getProductColor($productColorId);
        if (! $productColor) {
            return ResponseAlias::HTTP_CONFLICT;
        }

        $productColorStock = $this->getProductColorStock($productColorId);
        $userProductColorAvailability = $this->getUserProductColorAvailability($userId, $productColorId);

        $availability = $this->calculateAvailability($productColorStock, $productColor, $userProductColorAvailability);

        if (
            ! $productColorStock ||
            ($quantity > ($productColorStock->count ?? 0)) ||
            ($quantity > ($productColor->available_quantity ?? 0) && $quantity > ($productColor->available_gft ?? 0)) ||
            ($availability < $quantity)
        ) {
            return ResponseAlias::HTTP_CONFLICT;
        }

        $searchAttributes = [
            'user_id' => $userId,
            'product_color_id' => $productColorId,
        ];
        $data = [
            'user_id' => $userId,
            'product_color_id' => $productColorId,
            'quantity' => $quantity,
        ];

        if($promotionId) {
            $searchAttributes['promotion_id'] = $promotionId;
            $data['promotion_id'] = $promotionId;
        }

        return [
            'searchAttributes' => $searchAttributes,
            'data' => $data
        ];
    }
}
