<?php

namespace Database\Seeders;

use App\Models\LandingSection;
use App\Models\LandingSectionTranslation;
use App\Models\LandingSubSection;
use App\Models\LandingSubSectionTranslation;
use App\Models\Language;
use Illuminate\Database\Seeder;

final class LandingSectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sections = $this->listOfSections();
        $languageId = Language::query()->where('locale', 'en')->first()->id;

        foreach ($sections as $slug => $title) {
            $section = LandingSection::query()->create([
                'slug' => $slug,
            ]);

            LandingSectionTranslation::query()->create([
                'landing_section_id' => $section->id,
                'language_id' => $languageId,
                'title' => $title,
            ]);

            $subSections = $this->listOfSubSections()[$slug];
            foreach ($subSections as $subSectionData) {
                $subSection = LandingSubSection::query()->create([
                    'landing_section_id' => $section->id,
                ]);

                LandingSubSectionTranslation::query()->create([
                    'landing_sub_section_id' => $subSection->id,
                    'language_id' => $languageId,
                    'title' => $subSectionData['title'],
                    'text' => $subSectionData['text'],
                ]);

            }
        }
    }

    private function listOfSections(): array
    {
        return [
            'business-and-opportunities' => 'Business and Opportunities',
            'our-productions' => 'Our Productions',
            'offer' => 'Offer',
            'gallery' => 'Gallery',
        ];
    }

    private function listOfSubSections(): array
    {
        return [
            'business-and-opportunities' => [
                [
                    'title' => 'Eco-Friendly Innovation',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
                [
                    'title' => 'Financial Independence',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
                [
                    'title' => 'Collaborative Growth',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
            ],
            'our-productions' => [
                [
                    'title' => 'Coco lab soap',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
            ],
            'offer' => [
                [
                    'title' => '1. CULTURE OF NEW CLEANLINESS',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
                [
                    'title' => '2. SILVER ION TECHNOLOGY',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
                [
                    'title' => '3. UNIQUE PRODUCTS',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
            ],
            'gallery' => [
                [
                    'title' => 'Gallery',
                    'text' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque in ipsum id orci porta dapibus.',
                ],
            ],
        ];
    }
}
