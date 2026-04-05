<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BonusTypeEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Transaction;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class OldDbGetTransactions extends Command
{
    protected $signature = 'old-db:get-transactions';

    protected $description = 'Get Transactions from old db to new';

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly PeriodRepositoryInterface $periodRepository,
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        DB::select('SET FOREIGN_KEY_CHECKS=0;');
        $transactions = DB::connection('old-db')->select('
                SELECT *
                FROM transactions
                WHERE 1;
            ');

        $progressBar = $this->output->createProgressBar();
        $progressBar->setMaxSteps(count($transactions));
        $progressBar->start();

        $oldToNewWalletTypes = [
            'general' => 0,
            'bonus' => 1,
            'travel' => 2,
        ];

        foreach ($transactions as $transaction) {
            $userFrom = $this->userRepository->find($transaction->user_id_from, true);
            $userTo = $this->userRepository->find($transaction->user_id_to, true);

            if (! $userTo) {
                Log::info('User not found -> User Id To ' . $transaction->user_id_to);
            }

            if (! $userFrom) {
                Log::info('User not found -> User Id From ' . $transaction->user_id_from);
                continue;
            }

            $wallet = DB::connection('old-db')->select("
                SELECT *
                FROM wallets
                WHERE id = $transaction->wallet_id_from;
            ");

            $walletName = $wallet[0]->name ?? 'general';

            $currencyType = $walletName === 'bonus' ? 1 : 0;

            $bonusType = null;

            switch ($transaction->description) {
                case 'Personal Bonus':   $bonusType = BonusTypeEnum::PERSONAL->value;
                    break;
                case 'GFT Bonus':        $bonusType = BonusTypeEnum::GIFT->value;
                    break;
                case 'Mentor Bonus':     $bonusType = BonusTypeEnum::MENTOR->value;
                    break;
                case 'Group Bonus':      $bonusType = BonusTypeEnum::GROUP->value;
                    break;
                case 'Director Bonus':   $bonusType = BonusTypeEnum::DIRECTOR->value;
                    break;
                case 'Travel Bonus':     $bonusType = BonusTypeEnum::TRAVEL->value;
                    break;
                case 'Fast Start Bonus': $bonusType = BonusTypeEnum::FAST_START->value;
            }

            $walletFrom = $this->walletRepository->findWhereFirst([
                'user_id' => $transaction->user_id_from,
                'name' => $walletName,
            ]);
            $walletTo = $this->walletRepository->findWhereFirst([
                'user_id' => $transaction->user_id_to,
                'name' => $walletName,
            ]);

            $period = $this->periodRepository->getPeriodForDates($transaction->created_at);

            $transactionData = [
                'id' => $transaction->id,
                'period_id' => $period->id ?? 1,
                'user_id_from' => $transaction->user_id_from,
                'user_id_to' => $transaction->user_id_to,
                'wallet_id_from' => $walletFrom->id,
                'wallet_id_to' => $walletTo->id ?? null,
                'amount' => $transaction->amount,
                'type' => TransactionTypeEnum::E_WALLET->value,
                'wallet_type' => $oldToNewWalletTypes[$walletName],
                'currency_type' => $currencyType,
                'bonus_type' => $bonusType,
                'description' => $transaction->description,
                'created_at' => $transaction->created_at,
                'updated_at' => $transaction->updated_at,
            ];
            Transaction::withoutEvents(function () use ($transactionData) {
                $this->transactionRepository->insert($transactionData);
            });
            $progressBar->advance();
        }
        DB::select('SET FOREIGN_KEY_CHECKS=1;');
        $progressBar->finish();
    }
}
