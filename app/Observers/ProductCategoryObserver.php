<?php

namespace App\Observers;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Models\ProductCategory;
use App\Services\AccountActivityService;

final readonly class ProductCategoryObserver
{
    public function __construct(
        private AccountActivityService $accountActivityService,
    ) {}

    public function updated(ProductCategory $productCategory): void
    {
        $this->accountActivityService->createProductCategoryActivity(AccountActivityTrackingTypeEnum::UPDATE_CATEGORY->value, $productCategory);
    }

    public function deleting(ProductCategory $productCategory): void
    {
        $this->accountActivityService->createProductCategoryActivity(AccountActivityTrackingTypeEnum::DELETE_CATEGORY->value, $productCategory);
    }
}
