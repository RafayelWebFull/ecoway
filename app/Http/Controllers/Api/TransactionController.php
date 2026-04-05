<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\GetTransactionRequest;
use App\Http\Resources\Transactions\GetTransactionsForPartnerResource;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    public function getTransactionsForPartner(GetTransactionRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $transactions = $this->transactionService->getTransactionsForPartner($request->validated());

        if ($transactions) {
            return GetTransactionsForPartnerResource::collection($transactions);
        }

        return $this->response400();
    }
}
