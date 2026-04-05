<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class DecimalCurrencyValueRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Validates that the value is a non-negative number with up to 14 digits before the decimal
        // and up to 2 digits after the decimal (e.g. 0, 0.01, 1.99, 12345678901234.25).
        // Does not allow negative numbers, more than 2 decimal places, or leading zeros (except for 0 itself).

        $isValid = is_numeric($value)
            && $value >= 0
            && preg_match('/^(0|[1-9]\d{0,13})(\.\d{1,2})?$/', $value);

        if (! $isValid) {
            $fail("The value must be zero or greater and can have up to 2 decimal places only.");
        }
    }
}
