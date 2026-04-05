<?php

namespace App\Services;

use App\Formatters\Interfaces\GetTransactionRequestFormatterInterface;
use App\Repository\TransactionRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\Log;

final readonly class TransactionService
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private GetTransactionRequestFormatterInterface $getTransactionRequestFormatter,
    ) {}

    public function getTransactionsForPartner(array $filters)
    {
        $formatedData = ($this->getTransactionRequestFormatter)($filters);
        return $this->transactionRepository->getTransactionsForPartner(auth()->id(), $formatedData);
    }

    public function getTransactionsForAdmin(array $filters): object|false
    {
        try {
            $userId = $filters['user_id'];
            $formatedData = ($this->getTransactionRequestFormatter)($filters);

            return $this->transactionRepository->getWalletTransactionsForAdmin($userId, $formatedData);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
