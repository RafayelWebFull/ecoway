<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

final class PhoneNumberValidationRule implements ValidationRule
{
    /**
     * Default region used when a country code is not supplied.
     * Keeps backward compatibility with Egypt-first logic.
     */
    private const DEFAULT_REGION = 'EG';

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): void  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $util = PhoneNumberUtil::getInstance();
        $raw = trim((string) $value);

        try {
            $phoneNumber = $util->parse($raw, self::DEFAULT_REGION);
        } catch (NumberParseException $e) {
            $phoneNumber = null;
        }

        if (! $phoneNumber || ! $util->isValidNumber($phoneNumber)) {
            try {
                $fallbackNumber = $util->parse('+' . ltrim($raw, '+'), self::DEFAULT_REGION);
            } catch (NumberParseException) {
                $fallbackNumber = null;
            }

            if ($fallbackNumber && $util->isValidNumber($fallbackNumber)) {
                return;
            }

            $fail($this->formatMessage($attribute));
        }
    }

    private function formatMessage(string $attribute): string
    {
        $attributeLabel = str_replace(['_', '.'], ' ', $attribute);
        $attributeLabel = trim(preg_replace('/\s+/', ' ', strtolower($attributeLabel)));

        return sprintf('The %s format is invalid.', $attributeLabel);
    }
}
