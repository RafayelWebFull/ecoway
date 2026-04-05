<?php

namespace App\Rules;

use App\Enums\BannerTypeEnum;
use App\Repository\BannerRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class BannerCountValidationRule implements ValidationRule
{
    protected array $banners;

    public function __construct(array $banners)
    {
        $this->banners = $banners;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $validCount = config('bannerInfo.maxCount');

        $newBannerCount = collect($this->banners)
            ->filter(function ($banner) use ($value) {
                return isset($banner['type']) && $banner['type'] === $value['type'];
            })
            ->count();

        $bannerRepository = app(BannerRepositoryInterface::class);

        if (! isset($value['banner_id'])) {
            $bannerCount = $bannerRepository->getBannerCountByType($value['type']);

            if (
                $bannerCount >= $validCount ||
                $newBannerCount > $validCount ||
                ($bannerCount + $newBannerCount) > $validCount
            ) {
                $fail('The '.BannerTypeEnum::from($value['type'])->label().' banner count cannot more than '.config('bannerInfo.maxCount').'.');
            }
        }
    }
}
