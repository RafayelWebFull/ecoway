<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class TransferToAnotherUserReceiverSsidValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $sender = auth()->user();
        $receiverSsid = (int) $value;

        if ($sender?->ssid === $receiverSsid) {
            $fail('You cannot transfer to yourself or an invalid SSID.');
        }
    }
}
