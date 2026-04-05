<?php

namespace App\Rules;

use App\Repository\CountryRepositoryInterface;
use App\Repository\LocalCountryRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class LocalCountryUniqueRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $countryRepository = app(CountryRepositoryInterface::class);
        $localCountryRepository = app(LocalCountryRepositoryInterface::class);

        $country = $countryRepository->find($value);

        $localCountry = $localCountryRepository->firstWhere([
            'code' => $country->code,
        ]);

        if ($localCountry) {
            //TODO it will be translatable
            $fail("The country '{$country->code}' already exists.");
        }
    }
}
