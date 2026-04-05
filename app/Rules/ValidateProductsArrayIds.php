<?php

namespace App\Rules;

use App\Enums\StockTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Repository\OrderProductColorLogRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Translation\PotentiallyTranslatedString;

final class ValidateProductsArrayIds implements ValidationRule
{
    protected int $orderId;

    protected string $table;

    protected string $column;

    public function __construct($orderId, $table, $column = 'id')
    {
        $this->orderId = $orderId;
        $this->table = $table;
        $this->column = $column;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            $fail("The $attribute must be an array.");

            return;
        }

        $productColorIds = array_column($value, 'id');

        $existingProductColors = DB::table($this->table)
            ->whereIn($this->column, $productColorIds)
            ->pluck($this->column)
            ->toArray();

        foreach ($productColorIds as $productColorId) {
            if (! in_array($productColorId, $existingProductColors)) {
                $fail("The key $productColorId in $attribute does not exist in the database.");

                return;
            }
        }

        $userAvailabilityRepository = app(UserProductColorAvailabilityRepositoryInterface::class);
        $orderLogRepository = app(OrderProductColorLogRepositoryInterface::class);
        $stockRepository = app(StockRepositoryInterface::class);
        $orderRepository = app(OrderRepositoryInterface::class);
        $walletRepository = app(WalletRepositoryInterface::class);
        $productColorRepository = app(ProductColorRepositoryInterface::class);

        $order = $orderRepository->find($this->orderId);
        $isGftCurrency = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value;

        $userWallet = $walletRepository->firstWhere([
            'user_id' => $order->user_id,
            'type' => $order->order_payment_currency_type,
        ]);

        foreach ($value as $item) {
            $productColor = $productColorRepository->find($item['id']);

            $orderProductColorLog = $orderLogRepository->firstWhere([
                'order_id' => $this->orderId,
                'product_color_id' => $item['id'],
            ]);

            $userProductColorAvailability = $userAvailabilityRepository->firstWhere([
                'user_id' => $orderProductColorLog->order->user_id,
                'product_color_id' => $item['id'],
            ]);

            $productColorStock = $stockRepository->firstWhere([
                'product_color_id' => $item['id'],
                'type' => StockTypeEnum::STORE->value,
            ]);

            if (! $productColor || ! $productColorStock) {
                $fail("The product color with id {$item['id']} does not exist.");

                return;
            }

            $quantityDifference = $orderProductColorLog->quantity - $item['quantity'];
            $amountDifferenceGft = $orderProductColorLog->price_gft * abs($quantityDifference);

            if ($quantityDifference < 0) {
                if ($isGftCurrency && $userWallet->amount < $amountDifferenceGft) {
                    $fail("User wallet doesn't have enough money to purchase this product.");

                    return;
                }

                $quantityDifference = abs($quantityDifference);
                $userQuantity = $isGftCurrency
                    ? $userProductColorAvailability->gft_quantity ?? 0
                    : $userProductColorAvailability->quantity ?? 0;

                if (
                    (isset($userProductColorAvailability) && $userQuantity < $quantityDifference)
                    || $productColorStock->count < $quantityDifference) {
                    $fail("The quantity {$item['quantity']} does not match the user's product color.");
                }
            }
        }
    }
}
