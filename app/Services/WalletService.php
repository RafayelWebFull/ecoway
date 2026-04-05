<?php

namespace App\Services;

use App\Enums\NotificationTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\TransactionTypeEnum;
use App\Enums\WalletTypeEnum;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\TransferredUserRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class WalletService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private UserRepositoryInterface $userRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private TransferredUserRepositoryInterface $transferredUserRepository,
        private NotificationService $notificationService,
    ) {}

    public function changePinCode(array $data): int|false
    {
        try {
            DB::beginTransaction();
            $newPinCode = $this->walletRepository->generatePinCode();
            $this->walletRepository->updateWhere(
                ['id' => $data['wallet_id']],
                ['pin_code' => $newPinCode]
            );
            DB::commit();

            return $newPinCode;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function transferToAnotherUser(array $data): object|false
    {
        try {
            $user = auth()->user();
            $userGeneralWallet = $this->walletRepository->firstWhere([
                'user_id' => $user->id,
                'type' => WalletTypeEnum::GENERAL->value,
            ]);

            $receiverUser = $this->userRepository->firstWhere(['ssid' => $data['receiver_ssid']]);
            $receiverGeneralWallet = $this->walletRepository->firstWhere([
                'user_id' => $receiverUser->id,
                'type' => WalletTypeEnum::GENERAL->value,
            ]);

            DB::beginTransaction();
            $this->updateWallets($userGeneralWallet, $receiverGeneralWallet, $data['amount']);

            $transaction = $this->createTransactionForTransfer(
                $user->id,
                $receiverUser->id,
                $userGeneralWallet->id,
                $receiverGeneralWallet->id,
                $data
            );

            $this->notificationService->createNotification($receiverUser, NotificationTypeEnum::CREDITING_FUNDS_TO_ALL_WALLETS->value);

            if ($data['save_receiver']) {
                $this->createOrUpdateTransferredUsers($user, $receiverUser);
            }
            DB::commit();

            return $transaction;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createOrUpdateTransferredUsers(object $user, object $receiverUser): void
    {
        $user->transferredUsers()->updateOrCreate(
            ['transferred_user_id' => $receiverUser->id],
            ['transferred_user_id' => $receiverUser->id],
        );
    }

    private function createTransactionForTransfer(
        int $userId,
        int $receiverUserId,
        int $userWalletId,
        int $receiverUserWalletId,
        array $data
    ): object {
        return $this->transactionRepository->create([
            'user_id_from' => $userId,
            'user_id_to' => $receiverUserId,
            'wallet_id_from' => $userWalletId,
            'wallet_id_to' => $receiverUserWalletId,
            'amount' => $data['amount'],
            'type' => TransactionTypeEnum::E_WALLET->value,
            'wallet_type' => WalletTypeEnum::GENERAL->value,
            'currency_type' => TransactionCurrencyTypeEnum::CU->value,
            'description' => $data['description'],
        ]);
    }

    private function updateWallets(object $userGeneralWallet, object $receiverGeneralWallet, float $amount): void
    {
        $receiverGeneralWallet->update([
            'amount' => $receiverGeneralWallet->amount + $amount,
        ]);
        $userGeneralWallet->update([
            'amount' => $userGeneralWallet->amount - $amount,
        ]);
    }

    public function getTransferredUsers(): object|false
    {
        try {
            return $this->transferredUserRepository->findWhereWith(
                ['user_id' => auth()->id()],
                ['transferredUser']
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getWalletByUserId(array $data): false|object
    {
        try {
            return $this->walletRepository->findWhere([
                'user_id' => $data['user_id'],
            ]);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function removeTransferredUser(array $data): bool
    {
        try {
            $this->transferredUserRepository->deleteWhere(['id' => $data['transferred_user_id']]);

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
