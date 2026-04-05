<?php

namespace App\Rules;

use App\Repository\CartRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class PaidForOrderRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $repository = app(CartRepositoryInterface::class);
        $userId = auth()->id();
        $cart = $repository->getProductsFromCart($userId);

        if (! count($cart)) {
            //TODO it will be translatable
            $fail('In Cart, you don\'t have enough products to pay for.');
        }

        $amount = $cart->sum(function ($item) {

            return $item->productColor->product->price_cu * $item->quantity;
        });

        if ($value > $amount) {
            //TODO it will be translatable
            $fail('The amount paid for order must be less than the amount due.');
        }
    }
}
