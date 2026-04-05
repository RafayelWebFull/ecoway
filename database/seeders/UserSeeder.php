<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DocumentTypeEnum;
use App\Models\Country;
use App\Models\CountryRegion;
use App\Models\LocalCountry;
use App\Models\LocalCountryRegion;
use App\Models\Nationality;
use App\Models\Rank;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class UserSeeder extends Seeder
{
    public function run(): void
    {
        $usersData = [
            [
                'ssid' => 752967251,
                'name' => 'ECOWAY COMPANY',
                'email' => 'admin@gmail.com',
                'phone_number' => '+123456789',
                'rank_id' => Rank::first()->id,
                'password' => Hash::make('123456ecoway'),
                'finance_password' => Hash::make('123456ecoway'),
                'email_verified_at' => Carbon::now(),
            ],
        ];
        $userSettingData = [
            [
                'birthdate' => Carbon::now(),
                'local_country_id' => LocalCountry::first()->id,
                'local_country_region_id' => LocalCountryRegion::first()->id,
                'nationality_id' => Nationality::first()->id,
                'document_type' => DocumentTypeEnum::PASSPORT,
                'document_number' => '215856668',
                'address' => 'Jomala 14/12',
                'status' => '1',
            ],
        ];
        foreach ($usersData as $key => $userData) {
            $attributes = [
                'ssid' => $userData['ssid'],
            ];
            $user = User::query()->updateOrCreate($attributes, $userData);
            $user->settings()->create($userSettingData[$key]);
            $user->assignRole('super-admin');
        }
    }
}
