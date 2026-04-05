<?php

use App\Http\Controllers\Api\Admin\BannerController;
use App\Http\Controllers\Api\Admin\BonusController;
use App\Http\Controllers\Api\Admin\ContactDetailController;
use App\Http\Controllers\Api\Admin\LandingBannerController;
use App\Http\Controllers\Api\Admin\LandingSectionController;
use App\Http\Controllers\Api\Admin\LanguageController;
use App\Http\Controllers\Api\Admin\NotificationController;
use App\Http\Controllers\Api\Admin\PageController;
use App\Http\Controllers\Api\Admin\PeriodController;
use App\Http\Controllers\Api\Admin\PrivacyManagementPageController;
use App\Http\Controllers\Api\Admin\SocialMediaController;
use App\Http\Controllers\Api\Admin\StaticTranslationController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\ExportedFileController;
use App\Http\Controllers\Api\InformationManagementPageController;
use App\Http\Controllers\Api\LocalCountryController;
use App\Http\Controllers\Api\LocalCountryRegionController;
use App\Http\Controllers\Api\MarketingInformationPageController;
use App\Http\Controllers\Api\AcademyPageController;
use App\Http\Controllers\Api\NationalityController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ShippingPriceController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserReferralController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Middleware\FinancialPasswordMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
Route::group(['middleware' => ['auth:api']], function () {
    Route::group(['prefix' => 'user'], function () {
        Route::get('profile', [UserController::class, 'profile']);
        Route::get('shipping-address', [UserController::class, 'getShippingAddress']);
        Route::post('update', [UserController::class, 'update']);
        Route::get('user-with-children', [UserController::class, 'getUserWithChildren']);
        Route::get('user-in-current-period', [UserController::class, 'getUsersInCurrentPeriodForPartner']);
        Route::post('export-user-tree', [UserController::class, 'exportUserTree']);
        Route::apiResource('exported-files', ExportedFileController::class)
            ->only('index', 'destroy');
        Route::get('user-mentors', [UserController::class, 'getUserMentors']);
        Route::get('get-children-by-user', [UserController::class, 'getChildrenByUser']);
        Route::get('top-users', [UserController::class, 'getTopUsers']);
        Route::get('get-by-ssid', [UserController::class, 'getBySsid']);
        Route::get('get-user-by-id', [UserController::class, 'getUserById']);
        Route::get('get-period-history', [UserController::class, 'getUserPeriodHistory']);
        Route::get('get-user-team', [UserController::class, 'getUserTeam']);
        Route::get('get-activity-info', [UserController::class, 'getActivityInfo']);
        Route::get('get-personal-progress', [UserController::class, 'getPersonalProgress']);
        Route::get('search-by-name-ssid', [UserController::class, 'searchUserByNameSsid']);
        Route::get('get-users-group-by-rank', [UserController::class, 'getUsersGroupByRank']);
        Route::get('get-matches-users', [UserController::class, 'getMatchesUsers']);
        Route::get('get-longest-level', [UserController::class, 'getLongestLevel']);
        Route::get('bonuses/get-income-in-period', [BonusController::class, 'getIncomeInPeriod']);
        Route::get('bonuses/get-list-of-bonuses', [BonusController::class, 'getListOfBonuses']);
        Route::post('bonuses/export-list-of-bonuses', [BonusController::class, 'exportListOfBonuses']);
    });
    Route::post('referralLink', [UserReferralController::class, 'getReferralLink']);
    Route::post('carts', [CartController::class, 'createOrUpdate']);
    Route::delete('carts/{cart}', [CartController::class, 'destroy']);
    Route::get('carts', [CartController::class, 'index']);
    Route::post('carts/check', [CartController::class, 'checkQuantity']);
    Route::apiResource('shipping-prices', ShippingPriceController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    Route::get('shipping-prices/price', [ShippingPriceController::class, 'getRegionShippingPrice']);
    Route::get('shipping-prices/regions', [ShippingPriceController::class, 'getRegionsForShippingPrice']);
    Route::post('orders/cancel-by-partner', [OrderController::class, 'cancelByPartner']);
    Route::get('orders/get-orders-for-partner', [OrderController::class, 'getOrdersForPartner']);
    Route::post('orders/export-orders', [OrderController::class, 'exportOrders']);
    Route::apiResource('orders', OrderController::class)->only(['show', 'store']);
    Route::apiResource('information-management-pages', InformationManagementPageController::class)
        ->only('store', 'update', 'index', 'show', 'destroy');
    Route::apiResource('marketing-information-pages', MarketingInformationPageController::class)
        ->only('store', 'update', 'index', 'show', 'destroy');
    Route::apiResource('academy-pages', AcademyPageController::class)
        ->only('store', 'update', 'index', 'show', 'destroy');
    Route::post('/registration-by-partner', [RegistrationController::class, 'registrationByPartner']);
    Route::post('/registration-pro', [RegistrationController::class, 'registrationPro']);
    Route::post('wallets/change-pin-code', [WalletController::class, 'changePinCode']);
    Route::post('wallets/transfer-to-another-user', [WalletController::class, 'transferToAnotherUser'])
        ->middleware(FinancialPasswordMiddleware::class);
    Route::get('wallets/get-transferred-users', [WalletController::class, 'getTransferredUsers']);
    Route::post('wallets/remove-transferred-user', [WalletController::class, 'removeTransferredUser']);
    Route::get(
        'transactions/get-transactions-for-partner',
        [TransactionController::class, 'getTransactionsForPartner']
    );
    Route::get('notifications/get-notifications-for-partner', [NotificationController::class, 'getNotificationsForPartner']);
    Route::post('notifications/update-notification-status', [NotificationController::class, 'updateNotificationStatus']);
    Route::get('users/get-role-users', [UserController::class, 'getRoleUsers']);
    Route::get('get-periods', [AdminController::class, 'getPeriods']);
    Route::get('user/get-user-mentors-history', [UserController::class, 'getUserMentorsHistory']);
});

Route::apiResource('banner', BannerController::class)->only('index');
Route::apiResource('contact-details', ContactDetailController::class)->only('index');
Route::apiResource('social-media', SocialMediaController::class)->only('index');
Route::get('pages/get-for-footer', [PageController::class, 'getForFooter']);
Route::get('products/get-product-for-preview', [ProductController::class, 'getProductForPreview']);
Route::apiResource('products', ProductController::class)->only('index', 'show');
Route::apiResource('brands', BrandController::class)->only('index');
Route::get('categories/get-for-shopping-page', [ProductCategoryController::class, 'getForShoppingPage']);
Route::apiResource('categories', ProductCategoryController::class)->only('index');
Route::apiResource('local-country-regions', LocalCountryRegionController::class)->only('index');
Route::apiResource('local-countries', LocalCountryController::class)->only('index', 'show');
Route::apiResource('nationalities', NationalityController::class)->only('index');
Route::get('users/get-user-by-referral-code', [UserController::class, 'getUserByReferralCode']);
Route::get('static-translations/get-all-translations', [StaticTranslationController::class, 'getAllTranslations']);
Route::get('languages/get-active-languages', [LanguageController::class, 'getActiveLanguages']);
Route::get('privacy-management-pages', [PrivacyManagementPageController::class, 'index']);
Route::get('get-landing-banner', [LandingBannerController::class, 'getLandingBanner']);
Route::get('landing-sections/get-for-landing', [LandingSectionController::class, 'getForLanding']);
Route::get('get-current-period-date', [PeriodController::class, 'getCurrentPeriodDate']);
