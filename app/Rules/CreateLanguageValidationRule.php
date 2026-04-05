<?php

namespace App\Rules;

use App\Repository\CountryRepositoryInterface;
use App\Repository\LanguageRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class CreateLanguageValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $languageRepository = app(LanguageRepositoryInterface::class);
        $countryRepository = app(CountryRepositoryInterface::class);
        $country = $countryRepository->find($value);
        if ($country) {
            $language = $languageRepository->firstWhere(['locale' => $country->lang_code]);
            if ($language) {
                //TODO  IT will be translatable
                $fail('Language '.$language->locale.' already exists.');
            }
        }
    }
}
