<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class MaxPercentAmountValidationRule implements ValidationRule
{
    protected int $isPercent;

    public function __construct(int $isPercent)
    {
        $this->isPercent = $isPercent;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isPercent && $value > 100) {
            //TODO it will be translatable
            $fail('The Percent must be less than the 100.');
        }
    }
}
