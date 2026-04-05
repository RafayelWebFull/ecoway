<?php

namespace App\Rules;

use App\Enums\StockTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Repository\OrderRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class AddProductsInOrderValidationRule implements ValidationRule
{
    protected int $orderId;

    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
    }

    /**
     * Run the validation rule.
     *
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $orderRepo = app(OrderRepositoryInterface::class);
        $walletRepo = app(WalletRepositoryInterface::class);
        $productColorRepo = app(ProductColorRepositoryInterface::class);
        $userAvailabilityRepo = app(UserProductColorAvailabilityRepositoryInterface::class);
        $stockRepo = app(StockRepositoryInterface::class);

        $order = $orderRepo->find($this->orderId);

        if (! $order) {
            $fail("The order is invalid or not found.");
            return;
        }

        $branchId = $order->warehouse_id;
        $stockType = $branchId ? StockTypeEnum::BRANCH->value : StockTypeEnum::STORE->value;
        $branchStockType = $order->branch_stock_type;
        $isGft = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value;
        $priceField = $isGft ? 'price_gft' : 'price_cu';

        $senderUserId = ($order->warehouse_id && $order->order_payment_currency_type !== TransactionCurrencyTypeEnum::GFT->value)
            ? $order->warehouse_id
            : $order->user_id;

        $wallet = $walletRepo->firstWhere([
            'user_id' => $senderUserId,
            'type' => $order->order_payment_currency_type,
        ]);

        if (! $wallet) {
            $fail("User does not have a valid wallet for this transaction.");
            return;
        }

        $totalAmount = 0;

        foreach ($value as $item) {
            $productColor = $productColorRepo->find($item['id']);
            $quantity = (int) $item['quantity'];

            if (! $productColor) {
                $fail("Product color with ID {$item['id']} was not found.");
                return;
            }

            $price = $productColor->product->{$priceField} ?? null;
            if ($price === null) {
                $fail("Price is not available for product color ID {$item['id']}.");
                return;
            }

            $totalAmount += $quantity * $price;

            $stock = $stockRepo->firstWhere([
                'product_color_id' => $item['id'],
                'type' => $stockType,
                'branch_stock_type' => $branchStockType,
            ]);

            if (! $stock) {
                $fail("Stock not available for product color ID {$item['id']}.");
                return;
            }

            $userAvailability = $userAvailabilityRepo->firstWhere([
                'user_id' => $order->user_id,
                'product_color_id' => $item['id'],
            ]);

            $userAvailabilityQty = $isGft
                ? $userAvailability->gft_quantity ?? null
                : $userAvailability->quantity ?? null;


            if ($userAvailabilityQty && $userAvailabilityQty < $quantity) {
                $fail("Insufficient user product availability for product color ID {$item['id']}. Requested: {$quantity}, Available: {$userAvailabilityQty}.");
                return;
            }

            $availableQty = $isGft
                ? $productColor->available_gft ?? null
                : $productColor->available_quantity ?? null;

            if ($availableQty && $availableQty < $quantity) {
                $fail("Insufficient product availability for product color ID {$item['id']}. Requested: {$quantity}, Available: {$availableQty}.");
                return;
            }

            if ($stock->count < $quantity) {
                $fail("Insufficient stock for product color ID {$item['id']}. Requested: {$quantity}, In stock: {$stock->count}.");
                return;
            }
        }

        $insufficientFunds = $wallet->amount < $totalAmount;

        if ($isGft && $insufficientFunds) {
            $fail("Insufficient GFT balance. Required: {$totalAmount}, Available: {$wallet->amount}.");
        }
    }
}
