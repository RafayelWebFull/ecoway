<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlockStorePageRequest;
use App\Http\Requests\Admin\DepositAdminAccountRequest;
use App\Http\Requests\Admin\GetFinanceOperationRequest;
use App\Http\Requests\Admin\GetPartnerWalletsForAdminRequest;
use App\Http\Requests\Transaction\ExportWithdrawGroupPartnerRequest;
use App\Http\Requests\Transaction\GetTotalOrderAmountByDateRequest;
use App\Http\Requests\Transaction\GetTransactionRequest;
use App\Http\Requests\Transaction\GetWalletReportsByPeriodRequest;
use App\Http\Requests\User\BulkWithdrawAmountRequest;
use App\Http\Requests\User\CalculateAmountByPercentRequest;
use App\Http\Requests\User\GetMentorsStructureRequest;
use App\Http\Requests\User\GetUserQualificationRequest;
use App\Http\Requests\User\GetUsersWalletByTypeRequest;
use App\Http\Requests\User\TransferToUsersFromAdminRequest;
use App\Http\Requests\Wallet\BlockUserWalletRequest;
use App\Http\Requests\Wallet\GetUserWalletTransactionRequest;
use App\Http\Requests\Wallet\SendAmountToUserRequest;
use App\Http\Requests\Wallet\WithDrawAmountFromUserRequest;
use App\Http\Resources\Period\PeriodResource;
use App\Http\Resources\Transactions\GetTransactionsForAdminResource;
use App\Http\Resources\Transactions\GetTransactionsForPartnerResource;
use App\Http\Resources\User\GetUserForStorePageAvailabilityResource;
use App\Http\Resources\User\GetUserMentorsResource;
use App\Http\Resources\User\GetUserQualificationResource;
use App\Http\Resources\User\GetUsersWalletByTypeResource;
use App\Http\Resources\User\PartnerWalletsForAdminResource;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class AdminController extends Controller
{
    public function __construct(
        public readonly AdminService $adminService
    ) {}

    public function getFinanceOperations(GetFinanceOperationRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $transactions = $this->adminService->getTransactionsForAdmin($request->validated());

        if ($transactions) {
            return GetTransactionsForAdminResource::collection($transactions);
        }

        return $this->response400();
    }
    public function exportFinanceOperations(GetFinanceOperationRequest $request): JsonResponse
    {
        $isExported = $this->adminService->exportFinanceOperations($request->validated());

        if ($isExported) {
            return $this->response200();
        }

        return $this->response400();
    }
    public function getUserMentorsForAdmin(
        GetMentorsStructureRequest $request
    ): JsonResponse|AnonymousResourceCollection {
        $data = $this->adminService->getUserMentorsForAdmin($request->validated());

        if ($data) {
            return GetUserMentorsResource::collection($data);
        }

        return $this->response400();
    }

    public function depositAdminAccount(DepositAdminAccountRequest $request): JsonResponse
    {
        $depositAdminAccount = $this->adminService->depositAdminAccount($request->validated());

        if ($depositAdminAccount) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getWalletTransactionsForAdmin(
        GetTransactionRequest $request
    ): JsonResponse|AnonymousResourceCollection {
        $transactions = $this->adminService->getWalletTransactionsForAdmin($request->validated());

        if ($transactions) {
            return GetTransactionsForPartnerResource::collection($transactions);
        }

        return $this->response400();
    }

    public function getPartnerWalletsForAdmin(
        GetPartnerWalletsForAdminRequest $request
    ): array|JsonResponse {
        $data = $this->adminService->getPartnerWalletsForAdmin($request->validated());

        if ($data) {
            PartnerWalletsForAdminResource::collection($data['partners']);

            return $data;
        }

        return $this->response400();
    }

    public function exportUserWallet(GetPartnerWalletsForAdminRequest $request): JsonResponse
    {
        $isExported = $this->adminService->exportUserWallet($request->validated());

        if ($isExported) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getUserWalletTransactions(GetUserWalletTransactionRequest $request): JsonResponse|array
    {
        $data = $this->adminService->getUserWalletTransactions($request->validated());

        if ($data) {
            return $data;
        }

        return $this->response400();
    }

    public function blockUserWallet(BlockUserWalletRequest $request): JsonResponse
    {
        $isBlocked = $this->adminService->blockUserWallet($request->validated());

        if ($isBlocked) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function sendAmountToUser(SendAmountToUserRequest $request): JsonResponse
    {
        $isSend = $this->adminService->sendAmountToUser($request->validated());

        if ($isSend) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function withdrawAmountFromUser(WithDrawAmountFromUserRequest $request): JsonResponse
    {
        $isWithdraw = $this->adminService->withdrawAmountFromUser($request->validated());

        if ($isWithdraw) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getPeriods(): JsonResponse|AnonymousResourceCollection
    {
        $periods = $this->adminService->getPeriods();

        if ($periods) {
            return PeriodResource::collection($periods);
        }

        return $this->response400();
    }

    public function getWalletReportsByPeriod(GetWalletReportsByPeriodRequest $request): JsonResponse|array
    {
        $reports = $this->adminService->getWalletReportsByPeriod($request->validated());

        if ($reports) {
            return $reports;
        }

        return $this->response400();
    }

    public function getTotalOrderAmountByDate(GetTotalOrderAmountByDateRequest $request): JsonResponse|array
    {
        $reports = $this->adminService->getTotalOrderAmountByDate($request->validated());

        if ($reports) {
            return $reports;
        }

        return $this->response400();
    }

    public function getUsersWalletByType(GetUsersWalletByTypeRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $wallets = $this->adminService->getUsersWalletByType($request->validated());

        if ($wallets) {
            return GetUsersWalletByTypeResource::collection($wallets);
        }

        return $this->response400();
    }

    public function bulkWithdrawAmount(BulkWithdrawAmountRequest $request): JsonResponse
    {
        $bulkWithdrawAmountStatus = $this->adminService->bulkWithdrawAmount($request->validated());
        if (is_array($bulkWithdrawAmountStatus)) {
            return response()->json(['Invalid Users' => $bulkWithdrawAmountStatus], ResponseAlias::HTTP_CONFLICT);
        }

        if ($bulkWithdrawAmountStatus) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function calculateAmountByPercent(CalculateAmountByPercentRequest $request): float|JsonResponse
    {
        $amount = $this->adminService->calculateAmountByPercent($request->validated());

        if ($amount !== false) {
            return $amount;
        }

        return $this->response400();
    }

    public function exportWithdrawGroupPartners(ExportWithdrawGroupPartnerRequest $request): JsonResponse
    {

        $isExported = $this->adminService->exportWithdrawGroupPartners($request->validated());

        if ($isExported) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getUserQualifications(GetUserQualificationRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $qualifications = $this->adminService->getUserQualifications($request->validated());

        if ($qualifications) {
            return GetUserQualificationResource::collection($qualifications);
        }

        return $this->response400();
    }

    public function transferToUsersFromAdmin(TransferToUsersFromAdminRequest $request): JsonResponse
    {
        $transferStatus = $this->adminService->transferToUsersFromAdmin($request->validated());

        if ($transferStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($transferStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function exportReceiverGroupPartners(GetUserQualificationRequest $request): JsonResponse
    {
        $isExported = $this->adminService->exportReceiverGroupPartners($request->validated());

        if ($isExported) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function blockStorePage(BlockStorePageRequest $request): JsonResponse
    {
        $isBlocked = $this->adminService->blockStorePage($request->validated());

        if ($isBlocked) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function checkStorePageAvailability(): array|JsonResponse
    {
        $data = $this->adminService->checkStorePageAvailability();

        if ($data) {
            $data['users'] = GetUserForStorePageAvailabilityResource::collection($data['users']);

            return $data;
        }

        return $this->response400();
    }
}
