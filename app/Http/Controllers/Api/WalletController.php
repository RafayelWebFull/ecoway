<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\ChangePinCodeRequest;
use App\Http\Requests\Wallet\GetWalletByUserIdRequest;
use App\Http\Requests\Wallet\RemoveTransferredUserRequest;
use App\Http\Requests\Wallet\TransferToAnotherUserRequest;
use App\Http\Resources\Transactions\GetTransactionsForPartnerResource;
use App\Http\Resources\Wallet\GetTransferredUserResource;
use App\Http\Resources\Wallet\GetWalletResource;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService
    ) {}

    public function changePinCode(ChangePinCodeRequest $request): JsonResponse|int
    {
        $pinCode = $this->walletService->changePinCode($request->validated());

        return $pinCode ?: $this->response400();
    }

    public function transferToAnotherUser(
        TransferToAnotherUserRequest $request
    ): GetTransactionsForPartnerResource|JsonResponse {
        $transaction = $this->walletService->transferToAnotherUser($request->validated());

        if ($transaction) {
            return GetTransactionsForPartnerResource::make($transaction);
        }

        return $this->response400();
    }

    public function getTransferredUsers(): AnonymousResourceCollection|JsonResponse
    {
        $transferredUsers = $this->walletService->getTransferredUsers();

        if ($transferredUsers) {
            return GetTransferredUserResource::collection($transferredUsers);
        }

        return $this->response400();
    }

    public function removeTransferredUser(RemoveTransferredUserRequest $request): JsonResponse
    {
        $isRemoved = $this->walletService->removeTransferredUser($request->validated());

        if ($isRemoved) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getWalletByUserId(GetWalletByUserIdRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $wallets = $this->walletService->getWalletByUserId($request->validated());

        if ($wallets) {
            return GetWalletResource::collection($wallets);
        }

        return $this->response400();
    }
}
