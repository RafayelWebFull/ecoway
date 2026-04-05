<?php

declare(strict_types=1);

namespace App\Providers;

use App\Formatters\GeneralStockTransactionRequestFormatter;
use App\Formatters\Interfaces\GeneralStockTransactionRequestFormatterInterface;
use App\Repository\AccountActivityRepositoryInterface;
use App\Repository\BannerRepositoryInterface;
use App\Repository\BonusCalculationHistoryRepositoryInterface;
use App\Repository\BrandRepositoryInterface;
use App\Repository\CartRepositoryInterface;
use App\Repository\CombinedOrderRepositoryInterface;
use App\Repository\ContactDetailRepositoryInterface;
use App\Repository\ContactDetailTypeRepositoryInterface;
use App\Repository\CountryRegionRepositoryInterface;
use App\Repository\CountryRepositoryInterface;
use App\Repository\CurrencyExchangeRepositoryInterface;
use App\Repository\CurrencyRepositoryInterface;
use App\Repository\DeliveryWithdrawRequestRepositoryInterface;
use App\Repository\Eloquent\AccountActivityRepository;
use App\Repository\Eloquent\BannerRepository;
use App\Repository\Eloquent\BonusCalculationHistoryRepository;
use App\Repository\Eloquent\BrandRepository;
use App\Repository\Eloquent\CartRepository;
use App\Repository\Eloquent\CombinedOrderRepository;
use App\Repository\Eloquent\ContactDetailRepository;
use App\Repository\Eloquent\ContactDetailTypeRepository;
use App\Repository\Eloquent\CountryRegionRepository;
use App\Repository\Eloquent\CountryRepository;
use App\Repository\Eloquent\CurrencyExchangeRepository;
use App\Repository\Eloquent\CurrencyRepository;
use App\Repository\Eloquent\DeliveryWithdrawRequestRepository;
use App\Repository\Eloquent\ExportedFileRepository;
use App\Repository\Eloquent\FileRepository;
use App\Repository\Eloquent\HistoryRepository;
use App\Repository\Eloquent\InformationManagementPageRepository;
use App\Repository\Eloquent\InvoiceRepository;
use App\Repository\Eloquent\InvoiceTypeRepository;
use App\Repository\Eloquent\LandingBannerRepository;
use App\Repository\Eloquent\LandingSectionRepository;
use App\Repository\Eloquent\LandingSubSectionRepository;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\Eloquent\LocalCountryRegionRepository;
use App\Repository\Eloquent\LocalCountryRepository;
use App\Repository\Eloquent\LocalCurrencyRepository;
use App\Repository\Eloquent\MarketingInformationPageRepository;
use App\Repository\Eloquent\MarketingInformationSubPageRepository;
use App\Repository\Eloquent\AcademyPageRepository;
use App\Repository\Eloquent\AcademySubPageRepository;
use App\Repository\Eloquent\NationalityRepository;
use App\Repository\Eloquent\NotificationRepository;
use App\Repository\Eloquent\NotificationTypeRepository;
use App\Repository\Eloquent\NotificationTypeTranslationRepository;
use App\Repository\Eloquent\OrderProductColorLogRepository;
use App\Repository\Eloquent\OrderRepository;
use App\Repository\Eloquent\OrderSettingRepository;
use App\Repository\Eloquent\PageRepository;
use App\Repository\Eloquent\PageSettingRepository;
use App\Repository\Eloquent\PeriodRepository;
use App\Repository\Eloquent\PriorityUserContactRepository;
use App\Repository\Eloquent\PrivacyManagementPageRepository;
use App\Repository\Eloquent\ProductCategoryRepositoryRepository;
use App\Repository\Eloquent\ProductColorRepository;
use App\Repository\Eloquent\ProductColorTranslationHistoryRepository;
use App\Repository\Eloquent\ProductColorTranslationRepository;
use App\Repository\Eloquent\ProductRepository;
use App\Repository\Eloquent\ProductStockTransactionRepository;
use App\Repository\Eloquent\ProductTranslationRepository;
use App\Repository\Eloquent\PromotionBranchRepository;
use App\Repository\Eloquent\PromotionCountryRegionRepository;
use App\Repository\Eloquent\PromotionOrderRepository;
use App\Repository\Eloquent\PromotionProductRepository;
use App\Repository\Eloquent\PromotionRepository;
use App\Repository\Eloquent\PromotionTranslationRepository;
use App\Repository\Eloquent\RequestRejectFieldRepository;
use App\Repository\Eloquent\RetiredUserRepository;
use App\Repository\Eloquent\ReturnProductOrderRepository;
use App\Repository\Eloquent\ShippingPriceRepository;
use App\Repository\Eloquent\SiteCurrencyRepository;
use App\Repository\Eloquent\SocialMediaRepository;
use App\Repository\Eloquent\StaticTranslationRepository;
use App\Repository\Eloquent\StockOrderProductColorRepository;
use App\Repository\Eloquent\StockOrderRepository;
use App\Repository\Eloquent\StockRepository;
use App\Repository\Eloquent\TransactionRepository;
use App\Repository\Eloquent\TransferredUserRepository;
use App\Repository\Eloquent\UpdatePriorityContactRepository;
use App\Repository\Eloquent\UpdateProfileRequestRepository;
use App\Repository\Eloquent\UserCommentRepository;
use App\Repository\Eloquent\UserProductColorAvailabilityRepository;
use App\Repository\Eloquent\UserQualificationRepository;
use App\Repository\Eloquent\UserReferralRepository;
use App\Repository\Eloquent\UserRepository;
use App\Repository\Eloquent\UserSettingsRepository;
use App\Repository\Eloquent\UserShippingAddressRepository;
use App\Repository\Eloquent\WalletRepository;
use App\Repository\ExportedFileRepositoryInterface;
use App\Repository\FileRepositoryInterface;
use App\Repository\HistoryRepositoryInterface;
use App\Repository\InformationManagementPageRepositoryInterface;
use App\Repository\InvoiceRepositoryInterface;
use App\Repository\InvoiceTypeRepositoryInterface;
use App\Repository\LandingBannerRepositoryInterface;
use App\Repository\LandingSectionRepositoryInterface;
use App\Repository\LandingSubSectionRepositoryInterface;
use App\Repository\LanguageRepositoryInterface;
use App\Repository\LocalCountryRegionRepositoryInterface;
use App\Repository\LocalCountryRepositoryInterface;
use App\Repository\LocalCurrencyRepositoryInterface;
use App\Repository\MarketingInformationPageRepositoryInterface;
use App\Repository\MarketingInformationSubPageRepositoryInterface;
use App\Repository\AcademyPageRepositoryInterface;
use App\Repository\AcademySubPageRepositoryInterface;
use App\Repository\Mongo\Eloquent\UserPeriodHistoryRepository;
use App\Repository\Mongo\UserPeriodHistoryRepositoryInterface;
use App\Repository\NationalityRepositoryInterface;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\NotificationTypeRepositoryInterface;
use App\Repository\NotificationTypeTranslationRepositoryInterface;
use App\Repository\OrderProductColorLogRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\OrderSettingRepositoryInterface;
use App\Repository\PageRepositoryInterface;
use App\Repository\PageSettingRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\PriorityUserContactRepositoryInterface;
use App\Repository\PrivacyManagementPageRepositoryInterface;
use App\Repository\ProductCategoryRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\ProductColorTranslationHistoryRepositoryInterface;
use App\Repository\ProductColorTranslationRepositoryInterface;
use App\Repository\ProductRepositoryInterface;
use App\Repository\ProductStockTransactionRepositoryInterface;
use App\Repository\ProductTranslationRepositoryInterface;
use App\Repository\PromotionBranchRepositoryInterface;
use App\Repository\PromotionCountryRegionRepositoryInterface;
use App\Repository\PromotionOrderRepositoryInterface;
use App\Repository\PromotionProductRepositoryInterface;
use App\Repository\PromotionRepositoryInterface;
use App\Repository\PromotionTranslationRepositoryInterface;
use App\Repository\RequestRejectFieldRepositoryInterface;
use App\Repository\RetiredUserRepositoryInterface;
use App\Repository\ReturnProductOrderRepositoryInterface;
use App\Repository\ShippingPriceRepositoryInterface;
use App\Repository\SiteCurrencyRepositoryInterface;
use App\Repository\SocialMediaRepositoryInterface;
use App\Repository\StaticTranslationRepositoryInterface;
use App\Repository\StockOrderProductColorRepositoryInterface;
use App\Repository\StockOrderRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\TransferredUserRepositoryInterface;
use App\Repository\UpdatePriorityContactRepositoryInterface;
use App\Repository\UpdateProfileRequestRepositoryInterface;
use App\Repository\UserCommentRepositoryInterface;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use App\Repository\UserQualificationRepositoryInterface;
use App\Repository\UserReferralRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\UserSettingsRepositoryInterface;
use App\Repository\UserShippingAddressRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use Illuminate\Support\ServiceProvider;

final class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(ProductCategoryRepositoryInterface::class, ProductCategoryRepositoryRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(UserSettingsRepositoryInterface::class, UserSettingsRepository::class);
        $this->app->bind(UserReferralRepositoryInterface::class, UserReferralRepository::class);
        $this->app->bind(CurrencyRepositoryInterface::class, CurrencyRepository::class);
        $this->app->bind(CountryRepositoryInterface::class, CountryRepository::class);
        $this->app->bind(CountryRegionRepositoryInterface::class, CountryRegionRepository::class);
        $this->app->bind(CurrencyExchangeRepositoryInterface::class, CurrencyExchangeRepository::class);
        $this->app->bind(LocalCurrencyRepositoryInterface::class, LocalCurrencyRepository::class);
        $this->app->bind(LanguageRepositoryInterface::class, LanguageRepository::class);
        $this->app->bind(BrandRepositoryInterface::class, BrandRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(ProductTranslationRepositoryInterface::class, ProductTranslationRepository::class);
        $this->app->bind(ProductColorTranslationRepositoryInterface::class, ProductColorTranslationRepository::class);
        $this->app->bind(ProductColorRepositoryInterface::class, ProductColorRepository::class);
        $this->app->bind(CartRepositoryInterface::class, CartRepository::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(LocalCountryRegionRepositoryInterface::class, LocalCountryRegionRepository::class);
        $this->app->bind(ShippingPriceRepositoryInterface::class, ShippingPriceRepository::class);
        $this->app->bind(OrderSettingRepositoryInterface::class, OrderSettingRepository::class);
        $this->app->bind(UserShippingAddressRepositoryInterface::class, UserShippingAddressRepository::class);
        $this->app->bind(OrderProductColorLogRepositoryInterface::class, OrderProductColorLogRepository::class);
        $this->app->bind(
            ProductColorTranslationHistoryRepositoryInterface::class,
            ProductColorTranslationHistoryRepository::class
        );
        $this->app->bind(WalletRepositoryInterface::class, WalletRepository::class);
        $this->app->bind(TransactionRepositoryInterface::class, TransactionRepository::class);
        $this->app->bind(LocalCountryRepositoryInterface::class, LocalCountryRepository::class);
        $this->app->bind(NationalityRepositoryInterface::class, NationalityRepository::class);
        $this->app->bind(UpdateProfileRequestRepositoryInterface::class, UpdateProfileRequestRepository::class);
        $this->app->bind(RequestRejectFieldRepositoryInterface::class, RequestRejectFieldRepository::class);
        $this->app->bind(UserQualificationRepositoryInterface::class, UserQualificationRepository::class);
        $this->app->bind(UpdatePriorityContactRepositoryInterface::class, UpdatePriorityContactRepository::class);
        $this->app->bind(InformationManagementPageRepositoryInterface::class, InformationManagementPageRepository::class);
        $this->app->bind(SiteCurrencyRepositoryInterface::class, SiteCurrencyRepository::class);
        $this->app->bind(
            InformationManagementPageRepositoryInterface::class,
            InformationManagementPageRepository::class
        );
        $this->app->bind(MarketingInformationPageRepositoryInterface::class, MarketingInformationPageRepository::class);
        $this->app->bind(
            MarketingInformationSubPageRepositoryInterface::class,
            MarketingInformationSubPageRepository::class
        );
        $this->app->bind(AcademyPageRepositoryInterface::class, AcademyPageRepository::class);
        $this->app->bind(
            AcademySubPageRepositoryInterface::class,
            AcademySubPageRepository::class
        );
        $this->app->bind(FileRepositoryInterface::class, FileRepository::class);
        $this->app->bind(PriorityUserContactRepositoryInterface::class, PriorityUserContactRepository::class);
        $this->app->bind(RetiredUserRepositoryInterface::class, RetiredUserRepository::class);
        $this->app->bind(HistoryRepositoryInterface::class, HistoryRepository::class);
        $this->app->bind(PeriodRepositoryInterface::class, PeriodRepository::class);
        $this->app->bind(TransferredUserRepositoryInterface::class, TransferredUserRepository::class);
        $this->app->bind(ExportedFileRepositoryInterface::class, ExportedFileRepository::class);
        $this->app->bind(CombinedOrderRepositoryInterface::class, CombinedOrderRepository::class);
        $this->app->bind(UserPeriodHistoryRepositoryInterface::class, UserPeriodHistoryRepository::class);
        $this->app->bind(UserCommentRepositoryInterface::class, UserCommentRepository::class);
        $this->app->bind(BannerRepositoryInterface::class, BannerRepository::class);
        $this->app->bind(StockRepositoryInterface::class, StockRepository::class);
        $this->app->bind(ProductStockTransactionRepositoryInterface::class, ProductStockTransactionRepository::class);
        $this->app->bind(GeneralStockTransactionRequestFormatterInterface::class, GeneralStockTransactionRequestFormatter::class);
        $this->app->bind(StockOrderRepositoryInterface::class, StockOrderRepository::class);
        $this->app->bind(PageSettingRepositoryInterface::class, PageSettingRepository::class);
        $this->app->bind(ContactDetailRepositoryInterface::class, ContactDetailRepository::class);
        $this->app->bind(ContactDetailTypeRepositoryInterface::class, ContactDetailTypeRepository::class);
        $this->app->bind(SocialMediaRepositoryInterface::class, SocialMediaRepository::class);
        $this->app->bind(PageRepositoryInterface::class, PageRepository::class);
        $this->app->bind(StockOrderProductColorRepositoryInterface::class, StockOrderProductColorRepository::class);
        $this->app->bind(StaticTranslationRepositoryInterface::class, StaticTranslationRepository::class);
        $this->app->bind(BonusCalculationHistoryRepositoryInterface::class, BonusCalculationHistoryRepository::class);
        $this->app->bind(InvoiceRepositoryInterface::class, InvoiceRepository::class);
        $this->app->bind(InvoiceTypeRepositoryInterface::class, InvoiceTypeRepository::class);
        $this->app->bind(NotificationTypeRepositoryInterface::class, NotificationTypeRepository::class);
        $this->app->bind(NotificationTypeTranslationRepositoryInterface::class, NotificationTypeTranslationRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
        $this->app->bind(AccountActivityRepositoryInterface::class, AccountActivityRepository::class);
        $this->app->bind(UserProductColorAvailabilityRepositoryInterface::class, UserProductColorAvailabilityRepository::class);
        $this->app->bind(PrivacyManagementPageRepositoryInterface::class, PrivacyManagementPageRepository::class);
        $this->app->bind(LandingBannerRepositoryInterface::class, LandingBannerRepository::class);
        $this->app->bind(LandingSectionRepositoryInterface::class, LandingSectionRepository::class);
        $this->app->bind(LandingSubSectionRepositoryInterface::class, LandingSubSectionRepository::class);
        $this->app->bind(DeliveryWithdrawRequestRepositoryInterface::class, DeliveryWithdrawRequestRepository::class);
        $this->app->bind(ReturnProductOrderRepositoryInterface::class, ReturnProductOrderRepository::class);
        $this->app->bind(PromotionRepositoryInterface::class, PromotionRepository::class);
        $this->app->bind(PromotionProductRepositoryInterface::class, PromotionProductRepository::class);
        $this->app->bind(PromotionCountryRegionRepositoryInterface::class, PromotionCountryRegionRepository::class);
        $this->app->bind(PromotionBranchRepositoryInterface::class, PromotionBranchRepository::class);
        $this->app->bind(PromotionOrderRepositoryInterface::class, PromotionOrderRepository::class);
        $this->app->bind(PromotionTranslationRepositoryInterface::class, PromotionTranslationRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
