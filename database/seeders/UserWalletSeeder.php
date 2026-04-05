<?php

namespace Database\Seeders;

use App\Enums\WalletTypeEnum;
use App\Enums\WalletTypeNameEnum;
use App\Models\SiteCurrency;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

final class UserWalletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::get();
        if (! $users->isEmpty()) {
            foreach ($users as $user) {
                foreach (WalletTypeNameEnum::cases() as $walletName) {
                    $type = WalletTypeEnum::GENERAL->value;

                    if ($walletName->name == WalletTypeEnum::TRAVEL->name) {
                        $type = WalletTypeEnum::TRAVEL->value;
                    }

                    if ($walletName->name == WalletTypeEnum::BONUS->name) {
                        $type = WalletTypeEnum::BONUS->value;
                    }

                    $siteCurrencyId = SiteCurrency::where('name', $walletName->getLabel($walletName))->first()->id;
                    Wallet::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'site_currency_id' => $siteCurrencyId,
                            'type' => $type,
                        ],
                        [
                            'user_id' => $user->id,
                            'amount' => 9999,
                            'type' => $type,
                            'name' => $walletName->value,
                            'site_currency_id' => $siteCurrencyId,
                        ]);
                }
            }
        }
    }
}
