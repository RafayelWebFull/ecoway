<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ContainsValidJsonArrayRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_array($value)) {
            return;
        }

        foreach ($value as $nested) {
            if (is_array($nested)) {
                foreach ($nested as $item) {
                    $decoded = json_decode($item, true);
                    if (json_last_error() === JSON_ERROR_NONE && !empty($decoded)) {
                        return;
                    }
                }
            }
        }

        $fail("The {$attribute} field must contain at least one item");
    }

    public function message()
    {
        return 'At least one geo filter must contain a non-empty array.';
    }
}
