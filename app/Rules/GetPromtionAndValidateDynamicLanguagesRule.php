<?php

namespace App\Rules;

use App\Repository\LanguageRepositoryInterface;
use App\Repository\PromotionRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class GetPromtionAndValidateDynamicLanguagesRule implements ValidationRule
{
    protected ?int $promotionId;
    public function __construct(int $promotionId)
    {
        $this->promotionId = $promotionId;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $promotionRepository = app(PromotionRepositoryInterface::class);
        $languageRepository = app(LanguageRepositoryInterface::class);
        $promotion = $promotionRepository->find($this->promotionId);
        if ($promotion['type']->value != 2) {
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
