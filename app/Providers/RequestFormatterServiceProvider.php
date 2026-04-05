<?php

declare(strict_types=1);

namespace App\Providers;

use App\Formatters\BrandRequestFormatter;
use App\Formatters\CartRequestFormatter;
use App\Formatters\CreateNewNotificationRequestFormatter;
use App\Formatters\FinanceOperationRequestFormatter;
use App\Formatters\GetActivityRequestFormatter;
use App\Formatters\GetAllProductsForBranchRequestFormatter;
use App\Formatters\GetArchivedProductFilterRequestFormatter;
use App\Formatters\GetArchiveNotificationRequestFormatter;
use App\Formatters\GetBranchStockBalanceRequestFormatter;
use App\Formatters\GetCombinedOrderRequestFormatter;
use App\Formatters\GetCombinedOrdersForDeliveryAccountRequestFormatter;
use App\Formatters\GetCourierRequestFormatter;
use App\Formatters\GetDeliveryWithdrawRequestRequestFormatter;
use App\Formatters\GetExportedFileRequestFormatter;
use App\Formatters\GetListOfBonusesRequestFormatter;
use App\Formatters\GetMatchesUserRequestFormatter;
use App\Formatters\GetOrderListForAdminRequestFormatter;
use App\Formatters\GetOrderListForPartnerRequestFormatter;
use App\Formatters\GetOrdersForDeliveryAccountRequestFormatter;
use App\Formatters\GetPagesRequestFormatter;
use App\Formatters\GetPartnersListForAdminRequestFormatter;
use App\Formatters\GetPeriodListRequestFormatter;
use App\Formatters\GetProductFromBranchStockRequestFormatter;
use App\Formatters\GetProductsFromGeneralRequestFormatter;
use App\Formatters\GetReturnProductOrderRequestFormatter;
use App\Formatters\GetStaticTranslationRequestFormatter;
use App\Formatters\GetStockAnalyticsRequestFormatter;
use App\Formatters\GetStockOrderRequestFormatter;
use App\Formatters\GetTransactionRequestFormatter;
use App\Formatters\GetUserQualificationRequestFormatter;
use App\Formatters\GetUsersGroupByRankRequestFormatter;
use App\Formatters\GetUsersInNewPeriodForPartnerRequestFormatter;
use App\Formatters\GetUserWalletByTypeRequestFormatter;
use App\Formatters\GetUserWithChildrenRequestFormatter;
use App\Formatters\Interfaces\BrandRequestFormatterInterface;
use App\Formatters\Interfaces\CartRequestFormatterInterface;
use App\Formatters\Interfaces\CreateNewNotificationRequestFormatterInterface;
use App\Formatters\Interfaces\FinanceOperationRequestFormatterInterface;
use App\Formatters\Interfaces\GetActivityRequestFormatterInterface;
use App\Formatters\Interfaces\GetAllProductsForBranchRequestFormatterInterface;
use App\Formatters\Interfaces\GetArchivedProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\GetArchiveNotificationRequestFormatterInterface;
use App\Formatters\Interfaces\GetBranchStockBalanceRequestFormatterInterface;
use App\Formatters\Interfaces\GetCombinedOrderRequestFormatterInterface;
use App\Formatters\Interfaces\GetCombinedOrdersForDeliveryAccountRequestFormatterInterface;
use App\Formatters\Interfaces\GetCourierRequestFormatterInterface;
use App\Formatters\Interfaces\GetDeliveryWithdrawRequestRequestFormatterInterface;
use App\Formatters\Interfaces\GetExportedFileRequestFormatterInterface;
use App\Formatters\Interfaces\GetListOfBonusesRequestFormatterInterface;
use App\Formatters\Interfaces\GetMatchesUserRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrdersForDeliveryAccountRequestFormatterInterface;
use App\Formatters\Interfaces\GetPagesRequestFormatterInterface;
use App\Formatters\Interfaces\GetPartnersListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetPeriodListRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductFromBranchStockRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductsFromGeneralRequestFormatterInterface;
use App\Formatters\Interfaces\GetReturnProductOrderRequestFormatterInterface;
use App\Formatters\Interfaces\GetStaticTranslationRequestFormatterInterface;
use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;
use App\Formatters\Interfaces\GetStockOrderRequestFormatterInterface;
use App\Formatters\Interfaces\GetTransactionRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserQualificationRequestFormatterInterface;
use App\Formatters\Interfaces\GetUsersGroupByRankRequestFormatterInterface;
use App\Formatters\Interfaces\GetUsersInNewPeriodForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWalletByTypeRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;
use App\Formatters\Interfaces\PartnerWalletsForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\ProductCategoryRequestFormatterInterface;
use App\Formatters\Interfaces\ProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\ProductRequestFormaterInterface;
use App\Formatters\Interfaces\PromotionFilterRequestFormatterInterface;
use App\Formatters\Interfaces\UpdatePriorityContactRequestFormatterInterface;
use App\Formatters\Interfaces\UpdateProfileRequestFormatterInterface;
use App\Formatters\Interfaces\UserCommentRequestFormatterInterface;
use App\Formatters\PartnerWalletsForAdminRequestFormatter;
use App\Formatters\ProductCategoryRequestFormatter;
use App\Formatters\ProductFilterRequestFormatter;
use App\Formatters\ProductRequestFormatter;
use App\Formatters\PromotionFilterRequestFormatter;
use App\Formatters\UpdatePriorityContactRequestFormatter;
use App\Formatters\UpdateProfileRequestFormatter;
use App\Formatters\UserCommentRequestFormatter;
use App\Repository\Eloquent\ProductCategoryRepositoryRepository;
use App\Repository\ProductCategoryRepositoryInterface;
use Illuminate\Support\ServiceProvider;

final class RequestFormatterServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(ProductRequestFormaterInterface::class, ProductRequestFormatter::class);
        $this->app->bind(BrandRequestFormatterInterface::class, BrandRequestFormatter::class);
        $this->app->bind(ProductCategoryRequestFormatterInterface::class, ProductCategoryRequestFormatter::class);
        $this->app->bind(CartRequestFormatterInterface::class, CartRequestFormatter::class);
        $this->app->bind(
            GetUserWithChildrenRequestFormatterInterface::class,
            GetUserWithChildrenRequestFormatter::class
        );
        $this->app->bind(GetTransactionRequestFormatterInterface::class, GetTransactionRequestFormatter::class);
        $this->app->bind(
            GetUsersInNewPeriodForPartnerRequestFormatterInterface::class,
            GetUsersInNewPeriodForPartnerRequestFormatter::class
        );
        $this->app->bind(
            GetOrderListForPartnerRequestFormatterInterface::class,
            GetOrderListForPartnerRequestFormatter::class
        );
        $this->app->bind(
            UpdatePriorityContactRequestFormatterInterface::class,
            UpdatePriorityContactRequestFormatter::class
        );
        $this->app->bind(
            UpdateProfileRequestFormatterInterface::class,
            UpdateProfileRequestFormatter::class
        );
        $this->app->bind(
            GetUsersGroupByRankRequestFormatterInterface::class,
            GetUsersGroupByRankRequestFormatter::class
        );
        $this->app->bind(
            GetPartnersListForAdminRequestFormatterInterface::class,
            GetPartnersListForAdminRequestFormatter::class
        );
        $this->app->bind(
            GetMatchesUserRequestFormatterInterface::class,
            GetMatchesUserRequestFormatter::class
        );
        $this->app->bind(
            UserCommentRequestFormatterInterface::class,
            UserCommentRequestFormatter::class
        );
        $this->app->bind(
            FinanceOperationRequestFormatterInterface::class,
            FinanceOperationRequestFormatter::class
        );
        $this->app->bind(
            PartnerWalletsForAdminRequestFormatterInterface::class,
            PartnerWalletsForAdminRequestFormatter::class
        );

        $this->app->bind(
            GetUserWalletByTypeRequestFormatterInterface::class,
            GetUserWalletByTypeRequestFormatter::class
        );
        $this->app->bind(
            GetOrderListForAdminRequestFormatterInterface::class,
            GetOrderListForAdminRequestFormatter::class
        );
        $this->app->bind(
            GetUserQualificationRequestFormatterInterface::class,
            GetUserQualificationRequestFormatter::class
        );
        $this->app->bind(
            GetCombinedOrderRequestFormatterInterface::class,
            GetCombinedOrderRequestFormatter::class
        );
        $this->app->bind(
            ProductFilterRequestFormatterInterface::class,
            ProductFilterRequestFormatter::class
        );
        $this->app->bind(
            GetArchivedProductFilterRequestFormatterInterface::class,
            GetArchivedProductFilterRequestFormatter::class
        );
        $this->app->bind(
            GetProductsFromGeneralRequestFormatterInterface::class,
            GetProductsFromGeneralRequestFormatter::class
        );
        $this->app->bind(
            GetStockOrderRequestFormatterInterface::class,
            GetStockOrderRequestFormatter::class
        );
        $this->app->bind(GetPagesRequestFormatterInterface::class, GetPagesRequestFormatter::class);
        $this->app->bind(GetPeriodListRequestFormatterInterface::class, GetPeriodListRequestFormatter::class);
        $this->app->bind(
            GetStaticTranslationRequestFormatterInterface::class,
            GetStaticTranslationRequestFormatter::class
        );
        $this->app->bind(GetListOfBonusesRequestFormatterInterface::class, GetListOfBonusesRequestFormatter::class);
        $this->app->bind(
            CreateNewNotificationRequestFormatterInterface::class,
            CreateNewNotificationRequestFormatter::class
        );
        $this->app->bind(
            GetArchiveNotificationRequestFormatterInterface::class,
            GetArchiveNotificationRequestFormatter::class
        );
        $this->app->bind(
            GetActivityRequestFormatterInterface::class,
            GetActivityRequestFormatter::class
        );
        $this->app->bind(
            ProductCategoryRepositoryInterface::class,
            ProductCategoryRepositoryRepository::class
        );
        $this->app->bind(
            GetExportedFileRequestFormatterInterface::class,
            GetExportedFileRequestFormatter::class
        );
        $this->app->bind(
            GetCourierRequestFormatterInterface::class,
            GetCourierRequestFormatter::class
        );
        $this->app->bind(
            GetOrdersForDeliveryAccountRequestFormatterInterface::class,
            GetOrdersForDeliveryAccountRequestFormatter::class
        );
        $this->app->bind(
            GetDeliveryWithdrawRequestRequestFormatterInterface::class,
            GetDeliveryWithdrawRequestRequestFormatter::class
        );
        $this->app->bind(
            GetBranchStockBalanceRequestFormatterInterface::class,
            GetBranchStockBalanceRequestFormatter::class
        );
        $this->app->bind(
            GetAllProductsForBranchRequestFormatterInterface::class,
            GetAllProductsForBranchRequestFormatter::class
        );
        $this->app->bind(
            GetReturnProductOrderRequestFormatterInterface::class,
            GetReturnProductOrderRequestFormatter::class
        );
        $this->app->bind(
            GetProductFromBranchStockRequestFormatterInterface::class,
            GetProductFromBranchStockRequestFormatter::class
        );
        $this->app->bind(
            GetStockAnalyticsRequestFormatterInterface::class,
            GetStockAnalyticsRequestFormatter::class
        );
        $this->app->bind(
            GetCombinedOrdersForDeliveryAccountRequestFormatterInterface::class,
            GetCombinedOrdersForDeliveryAccountRequestFormatter::class
        );
        $this->app->bind(
            PromotionFilterRequestFormatterInterface::class,
            PromotionFilterRequestFormatter::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
