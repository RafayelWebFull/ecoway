<?php

namespace Database\Seeders;

use App\Models\CurrencyExchange;
use App\Models\LocalCountry;
use App\Models\LocalCountryRegion;
use App\Models\SiteCurrency;
use Illuminate\Database\Seeder;

final class LocalCountryAndRegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $list = $this->listOfCountries();
        foreach ($list as $country) {
            $dbCountry = LocalCountry::query()->create([
                'name' => $country->countryName,
                'lang_name' => $country->countryShortCode,
                'code' => $country->countryShortCode,
                'currency_code' => $country->currencyCode,
            ]);
            if ($dbCountry) {
                foreach ($country->regions as $region) {
                    LocalCountryRegion::query()->create([
                        'local_country_id' => $dbCountry->id,
                        'name' => $region->name,
                        'code' => $region->shortCode ?? '',
                    ]);
                }
                $siteCurrencies = SiteCurrency::query()->get();
                foreach ($siteCurrencies as $currency) {
                    CurrencyExchange::query()->create([
                        'site_currency_id' => $currency->id,
                        'local_country_id' => $dbCountry->id,
                        'rate' => 1,
                    ]);
                }

            }
        }
    }

    private function listOfCountries(): array
    {
        return json_decode(
            '[{
                "countryName": "Egypt",
                "countryShortCode": "EG",
                "currencyCode": "EGP",
                "regions": [
                  {
                      "name": "Alexandria",
                    "shortCode": "ALX"
                  },
                  {
                      "name": "Aswan",
                    "shortCode": "ASN"
                  },
                  {
                      "name": "Asyout",
                    "shortCode": "AST"
                  },
                  {
                      "name": "Bani Sueif",
                    "shortCode": "BNS"
                  },
                  {
                      "name": "Beheira",
                    "shortCode": "BH"
                  },
                  {
                      "name": "Cairo",
                    "shortCode": "C"
                  },
                  {
                      "name": "Daqahlia",
                    "shortCode": "DK"
                  },
                  {
                      "name": "Dumiat",
                    "shortCode": "DT"
                  },
                  {
                      "name": "El Bahr El Ahmar",
                    "shortCode": "BA"
                  },
                  {
                      "name": "El Ismailia",
                    "shortCode": "IS"
                  },
                  {
                      "name": "El Suez",
                    "shortCode": "SUZ"
                  },
                  {
                      "name": "El Wadi El Gedeed",
                    "shortCode": "WAD"
                  },
                  {
                      "name": "Fayoum",
                    "shortCode": "FYM"
                  },
                  {
                      "name": "Gharbia",
                    "shortCode": "GH"
                  },
                  {
                      "name": "Giza",
                    "shortCode": "GZ"
                  },
                  {
                      "name": "Helwan",
                    "shortCode": "HU"
                  },
                  {
                      "name": "Kafr El Sheikh",
                    "shortCode": "KFS"
                  },
                  {
                      "name": "Luxor",
                    "shortCode": "LX"
                  },
                  {
                      "name": "Matrouh",
                    "shortCode": "MT"
                  },
                  {
                      "name": "Menia",
                    "shortCode": "MN"
                  },
                  {
                      "name": "Menofia",
                    "shortCode": "MNF"
                  },
                  {
                      "name": "North Sinai",
                    "shortCode": "SIN"
                  },
                  {
                      "name": "Port Said",
                    "shortCode": "PTS"
                  },
                  {
                      "name": "Qalubia",
                    "shortCode": "KB"
                  },
                  {
                      "name": "Qena",
                    "shortCode": "KN"
                  },
                  {
                      "name": "Sharqia",
                    "shortCode": "SHR"
                  },
                  {
                      "name": "Sixth of October",
                    "shortCode": "SU"
                  },
                  {
                      "name": "Sohag",
                    "shortCode": "SHG"
                  },
                  {
                      "name": "South Sinai",
                    "shortCode": "JS"
                  }
                ]
        }]');
    }
}
