<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CountryAndRegionSeeder::class,
            CurrencySeeder::class,
            RoleSeeder::class,
            RankSeeder::class,
            LocalCountryAndRegionSeeder::class,
            LanguageSeeder::class,
            NationalitySeeder::class,
            SiteCurrencySeeder::class,
            StaticTranslationKeySeeder::class,
            StaticTranslationSeeder::class,
            PrivacyManagementPageSeeder::class,
            LandingSectionSeeder::class,
            NotificationTypeSeeder::class,
            InvoiceTypeSeeder::class,
            UserSeeder::class,
        ]);
    }
}
