<?php

namespace Database\Seeders;

use App\Models\Language;
use App\Models\PrivacyManagementPage;
use App\Models\PrivacyManagementPageTranslation;
use Illuminate\Database\Seeder;

final class PrivacyManagementPageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = $this->listOfPages();
        $languageId = Language::query()->where('locale', 'en')->first()->id;

        foreach ($pages as $slug => $title) {
            $page = PrivacyManagementPage::query()->create([
                'slug' => $slug,
            ]);

            PrivacyManagementPageTranslation::query()->create([
                'privacy_management_page_id' => $page->id,
                'language_id' => $languageId,
                'title' => $title,
                'text' => $title,
            ]);
        }
    }

    private function listOfPages(): array
    {
        return [
            'return-policy' => 'Return Policy',
            'shipping-rates' => 'Shipping Rates',
            'tax-number' => 'Tax Number',
            'faqs' => 'FAQs',
            'branches' => 'Branches',
            'about-company' => 'About Company',
            'privacy-policy' => 'Privacy Policy',
            'terms-and-conditions' => 'Terms & Conditions',
        ];
    }
}
