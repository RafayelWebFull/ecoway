<?php

namespace App\Observers;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Models\Transaction;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Services\AccountActivityService;

final readonly class TransactionObserver
{
    public function __construct(
        private PeriodRepositoryInterface $periodRepository,
        private AccountActivityService $accountActivityService,
        private UserRepositoryInterface $userRepository,
    ) {}

    public function creating(Transaction $transaction): void
    {
        $period = $this->periodRepository->getCurrentPeriod();
        $transaction->period_id = $period->id;
    }

    public function created(Transaction $transaction): void
    {
        $this->createTransactionActivity($transaction);
    }

    private function createTransactionActivity(Transaction $transaction): void
    {
        $sender = $this->userRepository->find($transaction->user_id_from);
        $receiver = $this->userRepository->find($transaction->user_id_to);
        $this->accountActivityService->createWalletTransactionAccountActivities(
            AccountActivityTrackingTypeEnum::WALLET_TRANSFER->value,
            $sender,
            $receiver,
            $transaction->currency_type,
            $transaction->amount,
            $transaction->description,
        );
    }
}
