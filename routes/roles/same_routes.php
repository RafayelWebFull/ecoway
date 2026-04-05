<?php

use App\Enums\RoleEnum;
use App\Http\Controllers\Api\Admin\AccountActivityController;
use App\Http\Controllers\Api\Admin\BannerController;
use App\Http\Controllers\Api\Admin\ContactDetailController;
use App\Http\Controllers\Api\Admin\CourierController;
use App\Http\Controllers\Api\Admin\DeliveryController;
use App\Http\Controllers\Api\Admin\InvoiceController;
use App\Http\Controllers\Api\Admin\LandingBannerController;
use App\Http\Controllers\Api\Admin\LandingSectionController;
use App\Http\Controllers\Api\Admin\LanguageController;
use App\Http\Controllers\Api\Admin\NotificationController;
use App\Http\Controllers\Api\Admin\NotificationTypeController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\PageController;
use App\Http\Controllers\Api\Admin\PeriodController;
use App\Http\Controllers\Api\Admin\PrivacyManagementPageController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\PromotionController;
use App\Http\Controllers\Api\Admin\SocialMediaController;
use App\Http\Controllers\Api\Admin\StaticTranslationController;
use App\Http\Controllers\Api\Admin\StockAnalyticsController;
use App\Http\Controllers\Api\Admin\StockController;
use App\Http\Controllers\Api\Admin\StockOrderController;
use App\Http\Controllers\Api\Admin\TransactionController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\BranchAccount\CombinedOrderController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\DeliveryAccount\DeliveryWithdrawRequestController;
use App\Http\Controllers\Api\LocalCountryController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SiteCurrencyController;
use App\Http\Controllers\Api\UpdatePriorityContactController;
use App\Http\Controllers\Api\UpdateProfileRequestController;
use App\Http\Controllers\Api\UserCommentController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WarehouseAccount\ReturnProductOrderController as WarehouseReturnProductOrderController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Middleware\FinancialPasswordMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:api', 'verified']], function () {
    Route::middleware(['role:'.implode('|', [
        RoleEnum::BRANCH_ACCOUNT->label(),
        RoleEnum::SUPER_ADMIN->label(),
        RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
        RoleEnum::WAREHOUSE_MANAGER->label(),
        RoleEnum::SUPPORT_ACCOUNT->label(),
        RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
    ])])->group(function () {
        Route::get('orders', [AdminOrderController::class, 'getOrders']);
        Route::get('get-product-priced-count', [AdminOrderController::class, 'getProductPricedCount']);
        Route::get('orders/{id}', [AdminOrderController::class, 'show']);
        Route::post('export-orders', [AdminOrderController::class, 'exportOrders']);
        Route::post('orders/update/{id}', [AdminOrderController::class, 'update']);
        Route::get('get-order-list-by-number', [AdminOrderController::class, 'getOrdersByNumber']);
        Route::get('get-order-ids-for-combine', [AdminOrderController::class, 'getOrderIdsForCombine']);
        Route::post('export-combined-orders', [CombinedOrderController::class, 'exportCombinedOrders']);
        Route::post('change-selected-orders-status', [AdminOrderController::class, 'changeSelectedOrdersStatus']);
        Route::apiResource('combined-orders', CombinedOrderController::class)
            ->only('store', 'index', 'show', 'update');
        Route::get('get-products-for-update-order', [AdminOrderController::class, 'getProductsForUpdateOrder']);
    });

    Route::middleware(['role:'.implode('|', [
        RoleEnum::WAREHOUSE_MANAGER->label(),
        RoleEnum::SUPER_ADMIN->label(),
        RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
        RoleEnum::SUPPORT_ACCOUNT->label(),
        RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
    ])])->group(function () {
        Route::group(['prefix' => 'stocks'], function () {
            Route::get('get-products-from-general', [StockController::class, 'getProductsFromGeneral']);
            Route::post('move-product-another-stock', [StockController::class, 'moveProductAnotherStock']);
            Route::get('get-general-stock-transactions', [StockController::class, 'getGeneralStockTransactions']);
            Route::post('unload-item-from-stock', [StockController::class, 'unloadItemFromStock']);
            Route::get('get-products-for-stock-order', [StockController::class, 'getProductsForStockOrder']);
            Route::post('export-general-stock-transactions', [StockController::class, 'exportGeneralStockTransactions']);
            Route::get('get-products-from-branch-stock', [StockController::class, 'getProductsFromBranchStock']);
            Route::post('export-products-from-branch-stock', [StockController::class, 'exportProductsFromBranchStock']);
        });
        Route::post('cancel-stock-order/{stock_order_id}', [StockOrderController::class, 'cancelOrder']);
        Route::apiResource('stock-orders', StockOrderController::class)
            ->except('destroy');
        Route::post('export-stock-orders', [StockOrderController::class, 'exportStockOrders']);
        Route::get('return-product-orders', [WarehouseReturnProductOrderController::class, 'getReturnProductOrders']);
        Route::post('return-product-orders/change-status', [WarehouseReturnProductOrderController::class, 'changeStatus']);
        Route::get('users/get-users-for-admin', [UserController::class, 'getUsersForAdmin']);
        Route::apiResource('couriers', CourierController::class);
        Route::get('get-delivery-orders', [DeliveryController::class, 'getDeliveryOrders']);
        Route::post('change-delivery-order-status', [DeliveryController::class, 'changeDeliveryOrderStatus']);
        Route::post('export-delivery-orders', [DeliveryController::class, 'exportDeliveryOrders']);
        Route::post('export-delivery-withdraw-requests', [DeliveryController::class, 'exportDeliveryWithdrawRequests']);
        Route::post('export-delivery-withdraw-request-orders', [DeliveryController::class, 'exportDeliveryWithdrawRequestOrders']);
    });

    Route::middleware(['role:'.implode('|', [
        RoleEnum::WAREHOUSE_MANAGER->label(),
        RoleEnum::SUPER_ADMIN->label(),
        RoleEnum::BRANCH_ACCOUNT->label(),
        RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
        RoleEnum::DELIVERY_ACCOUNT->label(),
        RoleEnum::SUPPORT_ACCOUNT->label(),
        RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
    ])])->group(function () {
        Route::get('/activities/get-activities', [AccountActivityController::class, 'getActivities']);
        Route::get('user/user-in-current-period-for-admin', [UserController::class, 'getUsersInCurrentPeriodForAdmin']);
        Route::get('users/user-comments', [UserCommentController::class, 'getUserComments']);
        Route::apiResource('user-comments', UserCommentController::class)
            ->only('store', 'index', 'destroy');
        Route::post('user/register-role', [RegistrationController::class, 'registerRole']);
        Route::prefix('delivery-account')->group(function () {
            Route::get('delivery-withdraw-requests', [DeliveryWithdrawRequestController::class, 'index']);
            Route::get('get-active-delivery-requests', [DeliveryWithdrawRequestController::class, 'getActiveDeliveryRequests']);
            Route::post('change-delivery-request-status', [DeliveryWithdrawRequestController::class, 'changeDeliveryRequestStatus']);
            Route::post('export-delivery-withdraw-requests', [DeliveryWithdrawRequestController::class, 'exportDeliveryWithdrawRequests']);
            Route::post('export-delivery-withdraw-request-orders', [DeliveryWithdrawRequestController::class, 'exportDeliveryWithdrawRequestOrders']);
            Route::post('make-read-delivery-requests', [DeliveryWithdrawRequestController::class, 'makeReadDeliveryRequests']);
        });
        Route::get('stock-analytics', [StockAnalyticsController::class, 'getStockAnalytics']);
        Route::post('export-stock-analytics', [StockAnalyticsController::class, 'exportStockAnalytics']);
        Route::get('get-products-for-stock-analytics', [ProductController::class, 'getProductsForStockAnalyticsFilter']);
        Route::get('stock-analytics-with-currency', [StockAnalyticsController::class, 'getStockAnalyticsWithCurrency']);
        Route::post('export-stock-analytics-with-currency', [StockAnalyticsController::class, 'exportStockAnalyticsWithCurrency']);
    });

    Route::middleware(['role:'.implode('|', [
        RoleEnum::SUPER_ADMIN->label(),
        RoleEnum::SUPPORT_ACCOUNT->label(),
        RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
        RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
        RoleEnum::WAREHOUSE_MANAGER->label(),
        RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
    ])])->group(function () {
        Route::post('brand/update-priority-status', [BrandController::class, 'updatePriorityStatus']);
        Route::apiResource('brands', BrandController::class)->except('index');
        Route::apiResource('categories', ProductCategoryController::class)
            ->except('index');
        Route::apiResource('products', ProductController::class)->only('store', 'update', 'destroy');
        Route::group(['prefix' => 'user'], function () {
            Route::post('update-by-admin', [UserController::class, 'updateByAdmin']);
            Route::get('priority-contacts', [UpdatePriorityContactController::class, 'getUserPriorityContacts']);
            Route::post('remove-user-priority-contact', [UserController::class,  'removeUserPriorityContact']);
            Route::post('delete-user', [UserController::class, 'deleteUser']);
            Route::get('user-mentors-for-admin', [AdminController::class, 'getUserMentorsForAdmin']);
            Route::post('deposit-admin-account', [AdminController::class, 'depositAdminAccount']);
            Route::get('partner-wallets-for-admin', [AdminController::class, 'getPartnerWalletsForAdmin']);
            Route::post('export-user-wallet', [AdminController::class, 'exportUserWallet']);
            Route::get('get-user-wallet-transactions', [AdminController::class, 'getUserWalletTransactions']);
            Route::post('block-user-wallet', [AdminController::class, 'blockUserWallet']);
            Route::post('send-amount-to-user', [AdminController::class, 'sendAmountToUser'])
                ->middleware(FinancialPasswordMiddleware::class);
            Route::post('withdraw-amount-from-user', [AdminController::class, 'withdrawAmountFromUser'])
                ->middleware(FinancialPasswordMiddleware::class);
            Route::get('get-users-wallet-by-type', [AdminController::class, 'getUsersWalletByType']);
            Route::post('bulk-withdraw-amount', [AdminController::class, 'bulkWithdrawAmount'])
                ->middleware(FinancialPasswordMiddleware::class);
            Route::post('calculate-amount-by-percent', [AdminController::class, 'calculateAmountByPercent']);
            Route::post('export-withdraw-group-partners', [AdminController::class, 'exportWithdrawGroupPartners']);
            Route::get('get-user-qualifications', [AdminController::class, 'getUserQualifications']);
            Route::post('transfer-to-users-from-admin', [AdminController::class, 'transferToUsersFromAdmin'])
                ->middleware(FinancialPasswordMiddleware::class);
            Route::post('export-receiver-group-partners', [AdminController::class, 'exportReceiverGroupPartners']);
        });
        Route::get('admin-wallet-transactions', [AdminController::class, 'getWalletTransactionsForAdmin']);
        Route::get('finance-operations', [AdminController::class, 'getFinanceOperations']);
        Route::post('export-finance-operations', [AdminController::class, 'exportFinanceOperations']);
        Route::apiResource('site-currencies', SiteCurrencyController::class)
            ->only('index');
        Route::post('local-countries/update-currencies', [LocalCountryController::class, 'updateCurrencies']);
        Route::apiResource('local-countries', LocalCountryController::class)
            ->only('store', 'destroy');
        Route::get('countries', [LocalCountryController::class, 'getCountries']);
        Route::get('get-wallet-by-user-id', [WalletController::class, 'getWalletByUserId']);
        Route::get('get-wallet-reports-by-period', [AdminController::class, 'getWalletReportsByPeriod']);
        Route::get('get-total-order-amount-by-date', [AdminController::class, 'getTotalOrderAmountByDate']);
        Route::group(['prefix' => 'admin'], function () {
            Route::post('pay-for-delivery', [AdminOrderController::class, 'payForDeliveryByAdmin']);
            Route::apiResource('combined-orders', CombinedOrderController::class)
                ->only('store', 'index', 'show', 'update');
            Route::post('pay-for-combine-delivery', [CombinedOrderController::class, 'payForCombineDelivery']);
            Route::get('partner-transactions-for-admin', [TransactionController::class, 'getTransactionsForAdmin']);
            Route::get('product-colors/get-for-create-products', [AdminProductController::class, 'getForCreateProducts']);
            Route::post('product-colors/update', [AdminProductController::class, 'updateProductColor']);
            Route::post('product-colors/archive', [AdminProductController::class, 'archiveProductColor']);
            Route::get('product-colors/get-archived-products', [AdminProductController::class, 'getArchivedProducts']);
            Route::post('product-colors/restore', [AdminProductController::class, 'restoreProductColor']);
            Route::get('products/{product}', [AdminProductController::class, 'getSingleProductForUpdate']);
            //TODO It Will Be Open After Release
            //Route::post('product-colors/hard-delete', [AdminProductController::class, 'deleteProductColor']);
            Route::apiResource('products', AdminProductController::class)
                ->only('index');
            Route::post('block-store-page', [AdminController::class, 'blockStorePage']);
            Route::get('check-store-page-availability', [AdminController::class, 'checkStorePageAvailability']);
            Route::apiResource('contact-details', ContactDetailController::class)->only('store');
            Route::apiResource('social-media', SocialMediaController::class)->only('store');
            Route::post('pages/update-for-footer', [PageController::class, 'updateForFooter']);
            Route::apiResource('pages', PageController::class)
                ->except('update');
            Route::post('export-periods', [PeriodController::class, 'exportPeriods']);
            Route::apiResource('periods', PeriodController::class)->only('index', 'update');
            Route::apiResource('languages', LanguageController::class)
                ->except('destroy');
            Route::post('static-translations/export-translations', [StaticTranslationController::class, 'exportTranslations']);
            Route::apiResource('static-translations', StaticTranslationController::class)
                ->only('index', 'store');
            Route::apiResource('notification-types', NotificationTypeController::class)
                ->only('index', 'show', 'update');
            Route::post('notifications/create-new-notification', [NotificationController::class, 'createNewNotification']);
            Route::get('notifications/get-archive-notifications', [NotificationController::class, 'getArchiveNotifications']);
            Route::post('block-user-priority', [UpdatePriorityContactController::class, 'blockUserPriority']);
            Route::post('block-user-for-top', [UserController::class, 'blockUserForTop']);
            Route::apiResource('banner', BannerController::class)->only('store');
            Route::apiResource('couriers', CourierController::class);
        });
        Route::post(
            'update-profile-requests/update/delete-request',
            [UpdateProfileRequestController::class, 'deleteRequest']
        );
        Route::post('update-profile-requests/reject', [UpdateProfileRequestController::class, 'rejectRequest']);
        Route::post('update-profile-requests/approve', [UpdateProfileRequestController::class, 'approveRequest']);
        Route::apiResource('update-profile-requests', UpdateProfileRequestController::class)
            ->only('index', 'show');
        Route::post(
            'priority-contact-requests/approved',
            [UpdatePriorityContactController::class, 'approveContactRequest']
        );
        Route::post('priority-contact-requests/reject', [UpdatePriorityContactController::class, 'rejectContactRequest']);
        Route::get('priority-contact-requests/single-request', [UpdatePriorityContactController::class, 'singleRequest']);
        Route::apiResource('priority-contact-requests', UpdatePriorityContactController::class)
            ->only('index');
        Route::post('privacy-management-pages/update', [PrivacyManagementPageController::class, 'update']);
        Route::post('landing-banners/update', [LandingBannerController::class, 'update']);
        Route::apiResource('landing-banners', LandingBannerController::class)
            ->only('index', 'store');
        Route::apiResource('landing-sections', LandingSectionController::class)
            ->only('index', 'update');
        Route::put('priority-contact-requests/update-by-admin', [UpdatePriorityContactController::class, 'updateByAdmin']);
    });

    Route::middleware(['role:'.implode('|', [
        RoleEnum::SUPER_ADMIN->label(),
        RoleEnum::SUPPORT_ACCOUNT->label(),
        RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
        RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
        RoleEnum::WAREHOUSE_MANAGER->label(),
        RoleEnum::BRANCH_ACCOUNT->label(),
        RoleEnum::DELIVERY_ACCOUNT->label(),
    ])])->group(function () {
        Route::group(['prefix' => 'invoices'], function () {
            Route::get('get-single-invoice', [InvoiceController::class, 'getSingleInvoice']);
            Route::get('get-group-invoice', [InvoiceController::class, 'getGroupInvoice']);
            Route::get('get-active-invoice', [InvoiceController::class, 'getActiveInvoice']);
            Route::post('activate-invoice-type-status', [InvoiceController::class, 'activateInvoiceTypeStatus']);
        });
        Route::post('change-combined-order-status', [CombinedOrderController::class, 'changeCombinedOrderStatus']);
        Route::post('user/change-order-status', [AdminOrderController::class, 'changeOrderStatus']);
    });
    Route::middleware(['role:'.implode('|', [
        RoleEnum::SUPER_ADMIN->label(),
        RoleEnum::SUPPORT_ACCOUNT->label(),
        RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
        RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
        RoleEnum::WAREHOUSE_MANAGER->label(),
        RoleEnum::BRANCH_ACCOUNT->label(),
        RoleEnum::DELIVERY_ACCOUNT->label(),
    ])])->group(function () {
        Route::prefix('promotions')->group(function () {
            Route::get('/', [PromotionController::class, 'index']);
            Route::get('/{promotion}', [PromotionController::class, 'show']);
            Route::post('/', [PromotionController::class, 'store']);
            Route::put('/{promotion}', [PromotionController::class, 'update']);
            Route::delete('/{promotion}', [PromotionController::class, 'destroy']);
            Route::get('/products/search', [PromotionController::class, 'searchProduct']);
            Route::post('/preview', [PromotionController::class, 'preview']);
            Route::post('/apply', [PromotionController::class, 'apply']);
        });
    });
});
