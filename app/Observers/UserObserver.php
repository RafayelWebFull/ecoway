<?php

namespace App\Observers;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\WalletTypeEnum;
use App\Enums\WalletTypeNameEnum;
use App\Models\User;
use App\Repository\SiteCurrencyRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use App\Services\AccountActivityService;

final readonly class UserObserver
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private WalletRepositoryInterface $walletRepository,
        private SiteCurrencyRepositoryInterface $siteCurrencyRepository,
        private AccountActivityService $accountActivityService,
    ) {}

    public function created(User $user): void
    {
        if (! $user->parent_ssid) {
            return;
        }

        $parents = $this->userRepository->getParents($user->id);

        $parentIds = array_reverse(array_column($parents, 'id'));
        $pos = implode('.', $parentIds);
        $user->qualification()->create([
            'pos' => $pos,
        ]);

        $this->createUserWallet($user);

        $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::REGISTERED_PARTNER->value, $user);
    }

    private function createUserWallet(User $user): void
    {
        foreach (WalletTypeNameEnum::cases() as $walletName) {
            $type = WalletTypeEnum::GENERAL->value;

            if ($walletName->name == WalletTypeEnum::TRAVEL->name) {
                $type = WalletTypeEnum::TRAVEL->value;
            }

            $pinCode = null;

            if ($walletName->name == WalletTypeEnum::BONUS->name) {
                $pinCode = $this->walletRepository->generatePinCode();
                $type = WalletTypeEnum::BONUS->value;
            }

            $siteCurrencyId = $this->siteCurrencyRepository->firstWhere(['name' => $walletName->getLabel($walletName)])->id;

            $this->walletRepository->create([
                'user_id' => $user->id,
                'amount' => 0,
                'type' => $type,
                'name' => $walletName->value,
                'site_currency_id' => $siteCurrencyId,
                'pin_code' => $pinCode,
            ]);
        }
    }
}
