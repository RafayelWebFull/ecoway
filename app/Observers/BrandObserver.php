<?php

namespace App\Observers;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Models\Brand;
use App\Services\AccountActivityService;

final readonly class BrandObserver
{
    public function __construct(
        private AccountActivityService $accountActivityService,
    ) {}

    public function creating(Brand $brand): void
    {
        $brand->created_by = auth()->id();
        $brand->updated_at = null;
    }

    public function updating(Brand $brand): void
    {
        $brand->updated_by = auth()->id();
    }

    public function updated(Brand $brand): void
    {
        $this->accountActivityService->createBrandActivity(AccountActivityTrackingTypeEnum::UPDATE_BRAND->value, $brand);
    }

    public function deleting(Brand $brand): void
    {
        $this->accountActivityService->createBrandActivity(AccountActivityTrackingTypeEnum::DELETE_BRAND->value, $brand);
    }
}
