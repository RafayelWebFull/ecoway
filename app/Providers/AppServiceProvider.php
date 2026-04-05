<?php

namespace App\Providers;

use App\Models\Brand;
use App\Models\Order;
use App\Models\ProductCategory;
use App\Models\ProductColor;
use App\Models\Promotion;
use App\Models\Transaction;
use App\Models\User;
use App\Observers\BrandObserver;
use App\Observers\OrderObserver;
use App\Observers\ProductCategoryObserver;
use App\Observers\ProductColorObserver;
use App\Observers\PromotionObserver;
use App\Observers\TransactionObserver;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->bootObservers();
        Passport::enablePasswordGrant();
    }

    public function bootObservers(): void
    {
        User::observe(UserObserver::class);
        Brand::observe(BrandObserver::class);
        ProductColor::observe(ProductColorObserver::class);
        Order::observe(OrderObserver::class);
        Transaction::observe(TransactionObserver::class);
        ProductCategory::observe(ProductCategoryObserver::class);
        Promotion::observe(PromotionObserver::class);
    }
}
