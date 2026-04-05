<?php

namespace Database\Seeders;

use App\Models\SiteCurrency;
use Illuminate\Database\Seeder;

final class SiteCurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $currencies = [
            'cu' => 'CU',
            'gft' => 'GFT',
        ];
        foreach ($currencies as $code => $name) {
            SiteCurrency::query()->create([
                'code' => $code,
                'name' => $name,
            ]);
        }
    }
}
