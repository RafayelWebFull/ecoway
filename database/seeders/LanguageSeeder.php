<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

final class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $languages = [
            'en' => 'English',
            'ar' => 'Arabic',
        ];

        $nicknames = [
            'en' => 'ENG',
            'ar' => 'ARA',
        ];

        foreach ($languages as $locale => $name) {
            $isDefault = $locale === 'en';
            $isActive = $locale === 'en';

            Language::query()->updateOrCreate(
                ['locale' => $locale],
                [
                    'locale' => $locale,
                    'name' => $name,
                    'nickname' => $nicknames[$locale],
                    'is_active' => $isActive,
                    'is_default' => $isDefault,
                ]
            );
        }
    }
}
