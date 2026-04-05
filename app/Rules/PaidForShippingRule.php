<?php

namespace App\Rules;

use App\Repository\ShippingPriceRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class PaidForShippingRule implements ValidationRule
{
    protected int $localCountryRegionId;

    public function __construct(int $localCountryRegionId)
    {
        $this->localCountryRegionId = $localCountryRegionId;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $repository = app(ShippingPriceRepositoryInterface::class);
        $shippingArea = $repository->firstWhere(['local_country_region_id' => $this->localCountryRegionId]);

        if ($shippingArea && $value > $shippingArea->price) {
            //TODO it will be translatable
            $fail('The amount paid for shipping must be less than the amount due.');
        }
    }
}
