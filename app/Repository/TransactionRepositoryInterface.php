<?php

namespace App\Repository;

use App\Formatters\Interfaces\FinanceOperationRequestFormatterInterface;
use App\Formatters\Interfaces\GetListOfBonusesRequestFormatterInterface;
use App\Formatters\Interfaces\GetTransactionRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface TransactionRepositoryInterface extends BaseRepositoryInterface
{
    public function getTransactionsForPartner(int $userId, GetTransactionRequestFormatterInterface $filters);

    public function getTransactionsForAdmin(
        FinanceOperationRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator;

    public function getWalletTransactionsForAdmin(
        int $userId,
        GetTransactionRequestFormatterInterface $formatedFilters
    );

    public function getWalletTransactionReceiverSum(int $walletId);

    public function getWalletTransactionSentSum(int $walletId);

    public function getPeriodSentBonusesByWallet(int $periodId, int $walletType): float;

    public function getBonusesByPeriod(int $userId, int $periodId, int $bonusType): float;

    public function getListOfBonuses(
        GetListOfBonusesRequestFormatterInterface $formatedFilters,
        int $periodId,
        int $userId,
    ): LengthAwarePaginator;

    public function getListOfBonusesForExport(int $periodId, int $userId): object;

    public function getTotalOrderAmountByDate(array $data, int $type): float;

    public function getTransactionsForExport(FinanceOperationRequestFormatterInterface $formatedFilters): object;
}
