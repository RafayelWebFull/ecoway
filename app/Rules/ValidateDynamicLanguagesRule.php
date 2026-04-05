<?php

namespace App\Rules;

use App\Repository\LanguageRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidateDynamicLanguagesRule implements ValidationRule
{
    protected int $type;

    public function __construct(int $type)
    {
        $this->type = $type;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $languageRepository = app(LanguageRepositoryInterface::class);
        if ($this->type != 2) {
            return;
        }

        if (!is_array($value)) {
            $fail("The {$attribute} field is required and must be an array.");
            return;
        }

        $languages = $languageRepository->getActiveLanguages()->pluck('locale')->toArray();
        $requestLanguages = array_keys($value);

        foreach ($requestLanguages as $lang) {
            if (!in_array($lang, $languages)) {
                $fail("Invalid language code '{$lang}'.");
                return;
            }
        }

        foreach ($languages as $lang) {
            if (!array_key_exists($lang, $value)) {
                $fail("Missing required description for language '{$lang}'.");
                return;
            }

            if (!is_string($value[$lang]) || trim($value[$lang]) === '') {
                $fail("Description for language '{$lang}' must be a non-empty string.");
                return;
            }
        }
    }
}
