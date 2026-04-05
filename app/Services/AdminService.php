<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\PageTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\TransactionTypeEnum;
use App\Enums\WalletTypeEnum;
use App\Formatters\Interfaces\FinanceOperationRequestFormatterInterface;
use App\Formatters\Interfaces\GetTransactionRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserQualificationRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWalletByTypeRequestFormatterInterface;
use App\Formatters\Interfaces\PartnerWalletsForAdminRequestFormatterInterface;
use App\Jobs\ExportFinanceOperationsJob;
use App\Jobs\ExportGroupTransferPartnerJob;
use App\Jobs\ExportGroupWithdrawalPartnerJob;
use App\Jobs\ExportUserWalletJob;
use App\Repository\PageSettingRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\SiteCurrencyRepositoryInterface;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\UserSettingsRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class AdminService
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private FinanceOperationRequestFormatterInterface $financeOperationRequestFormatter,
        private UserService $userService,
        private UserRepositoryInterface $userRepository,
        private WalletRepositoryInterface $walletRepository,
        private SiteCurrencyRepositoryInterface $siteCurrencyRepository,
        private GetTransactionRequestFormatterInterface $getTransactionRequestFormatter,
        private PartnerWalletsForAdminRequestFormatterInterface $partnerWalletsForAdminRequestFormatter,
        private PeriodRepositoryInterface $periodRepository,
        private GetUserWalletByTypeRequestFormatterInterface $getUserWalletByTypeRequestFormatter,
        private GetUserQualificationRequestFormatterInterface $getUserQualificationRequestFormatter,
        private UserSettingsRepositoryInterface $userSettingsRepository,
        private PageSettingRepositoryInterface $pageSettingRepository,
        private AccountActivityService $accountActivityService,
        private NotificationService $notificationService,
    ) {}

    public function getTransactionsForAdmin(array $filters): false|object
    {
        try {
            $formatedFilters = ($this->financeOperationRequestFormatter)($filters);

            return $this->transactionRepository->getTransactionsForAdmin($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function getUserMentorsForAdmin(array $data): array
    {
        $userId = auth()->id();
        $childId = $data['child_id'];
        $childLevel = $this->userService->getLevelById($childId, $userId);
        $profileImageFolder = config('storageFolder.user_profile');

        return $this->userRepository->getUserMentors($userId, $childId, $childLevel, $profileImageFolder);
    }

    public function depositAdminAccount(array $data): bool
    {
        try {
            $walletType = $data['wallet_type'];
            $amount = $data['amount'];
            $userid = auth()->id();
            $adminWallet = $this->walletRepository->firstWhere([
                'user_id' => $userid,
                'type' => $walletType,
            ]);
            $currency = $this->siteCurrencyRepository->find($adminWallet->site_currency_id);
            $currencyType = TransactionCurrencyTypeEnum::valueFromLabel($currency->name);
            DB::beginTransaction();
            $adminWallet->increment('amount', $amount);
            $this->createTransactionForDepositAdminAccount(
                $userid,
                $userid,
                $adminWallet->id,
                $adminWallet->id,
                $walletType,
                $data['amount'],
                $currencyType,
            );
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createTransactionForDepositAdminAccount(
        int $userId,
        int $receiverUserId,
        int $userWalletId,
        int $receiverUserWalletId,
        int $walletType,
        float $amount,
        int $currencyType,
    ): void {
        $this->transactionRepository->create([
            'user_id_from' => $userId,
            'user_id_to' => $receiverUserId,
            'wallet_id_from' => $userWalletId,
            'wallet_id_to' => $receiverUserWalletId,
            'amount' => $amount,
            'type' => TransactionTypeEnum::E_WALLET->value,
            'wallet_type' => $walletType,
            'currency_type' => $currencyType,
            'description' => config('transactionInfo.description_deposit_admin_account'),
        ]);
    }

    public function getWalletTransactionsForAdmin(array $filters)
    {
        $userId = auth()->id();
        $formatedData = ($this->getTransactionRequestFormatter)($filters);

        return $this->transactionRepository->getWalletTransactionsForAdmin($userId, $formatedData);
    }

    public function getPartnerWalletsForAdmin(array $filters): array|false
    {
        try {
            $formattedFilters = ($this->partnerWalletsForAdminRequestFormatter)($filters);

            $data['partners'] = $this->userRepository->getPartnerWalletsForAdmin($formattedFilters);
            $data['filter_result']['general_sum'] = $this->userRepository->getPartnerWalletsForAdminWalletsSum(
                $formattedFilters,
                WalletTypeEnum::GENERAL->value,
            );
            $data['filter_result']['bonus_sum'] = $this->userRepository->getPartnerWalletsForAdminWalletsSum(
                $formattedFilters,
                WalletTypeEnum::BONUS->value,
            );
            $data['filter_result']['travel_sum'] = $this->userRepository->getPartnerWalletsForAdminWalletsSum(
                $formattedFilters,
                WalletTypeEnum::TRAVEL->value,
            );

            return $data;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function exportUserWallet(array $filters): bool
    {
        try {
            $formattedFilters = ($this->partnerWalletsForAdminRequestFormatter)($filters);
            $user = auth()->user();

            dispatch(new ExportUserWalletJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportFinanceOperations(array $filters): bool
    {
        try {
            $formattedFilters = ($this->financeOperationRequestFormatter)($filters);
            $user = auth()->user();

            dispatch(new ExportFinanceOperationsJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserWalletTransactions(array $data): array|false
    {
        try {
            $userId = $data['user_id'];
            $userWallet = $this->walletRepository->findWhere([
                'user_id' => $userId,
            ]);

            $data = [];
            foreach ($userWallet as $wallet) {
                $data[$wallet->name]['id'] = $wallet->id;
                $data[$wallet->name]['available_amount'] = (float) $wallet->amount;
                $data[$wallet->name]['total_received_amount'] =
                    (float) $this->transactionRepository->getWalletTransactionReceiverSum($wallet->id);
                $data[$wallet->name]['total_amount'] =
                    (float) $this->transactionRepository->getWalletTransactionSentSum($wallet->id);
                $data[$wallet->name]['all_total_amount'] = (float) ($data[$wallet->name]['total_received_amount']
                    + $data[$wallet->name]['total_amount']);
                $data[$wallet->name]['is_active'] = $wallet->is_active;
            }

            return $data;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function blockUserWallet(array $data): bool
    {
        try {
            DB::beginTransaction();
            $wallets = $data['wallets'];
            foreach ($wallets as $wallet) {
                $walletData = $this->walletRepository->find($wallet['id']);
                $walletData->update(['is_active' => $wallet['action']]);

                $this->createBlockUserWalletActivity($wallet['id'], $wallet['action']);
                if ($walletData->type === WalletTypeEnum::GENERAL->value) {
                    $this->notificationService->createNotification($walletData->user, NotificationTypeEnum::BLOCKED_CU_WALLET->value);
                }
            }
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function sendAmountToUser(array $data): bool
    {
        try {
            $user = auth()->user();
            $userWallet = $this->walletRepository->firstWhere([
                'user_id' => $user->id,
                'type' => $data['wallet_type'],
            ]);

            $receiverUser = $this->userRepository->find($data['receiver_id']);
            $receiverWallet = $this->walletRepository->firstWhere([
                'user_id' => $receiverUser->id,
                'type' => $data['wallet_type'],
            ]);
            $currency = $this->siteCurrencyRepository->find($receiverWallet->site_currency_id);
            $data['currency_type'] = TransactionCurrencyTypeEnum::valueFromLabel($currency->name);
            DB::beginTransaction();
            $this->updateWallets($userWallet, $receiverWallet, $data['amount']);

            $this->createTransactionForTransfer(
                $user->id,
                $receiverUser->id,
                $userWallet->id,
                $receiverWallet->id,
                $data
            );
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateWallets(object $senderGeneralWallet, object $receiverGeneralWallet, float $amount): void
    {
        $receiverGeneralWallet->update([
            'amount' => $receiverGeneralWallet->amount + $amount,
        ]);
        $senderGeneralWallet->update([
            'amount' => $senderGeneralWallet->amount - $amount,
        ]);
    }

    private function createTransactionForTransfer(
        int $userId,
        int $receiverUserId,
        int $userWalletId,
        int $receiverUserWalletId,
        array $data
    ): void {
        $this->transactionRepository->create([
            'user_id_from' => $userId,
            'user_id_to' => $receiverUserId,
            'wallet_id_from' => $userWalletId,
            'wallet_id_to' => $receiverUserWalletId,
            'amount' => $data['amount'],
            'type' => TransactionTypeEnum::E_WALLET->value,
            'wallet_type' => $data['wallet_type'],
            'currency_type' => $data['currency_type'],
            'description' => $data['description'],
        ]);
    }

    public function withdrawAmountFromUser(array $data): bool
    {
        try {
            $user = $this->userRepository->find($data['withdrawer_id']);
            $userWallet = $this->walletRepository->firstWhere([
                'user_id' => $user->id,
                'type' => $data['wallet_type'],
            ]);

            $receiverUser = auth()->user();
            $receiverWallet = $this->walletRepository->firstWhere([
                'user_id' => $receiverUser->id,
                'type' => $data['wallet_type'],
            ]);
            $currency = $this->siteCurrencyRepository->find($receiverWallet->site_currency_id);
            $data['currency_type'] = TransactionCurrencyTypeEnum::valueFromLabel($currency->name);
            DB::beginTransaction();
            $this->updateWallets($userWallet, $receiverWallet, $data['amount']);

            $this->createTransactionForTransfer(
                $user->id,
                $receiverUser->id,
                $userWallet->id,
                $receiverWallet->id,
                $data
            );
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getPeriods(): object|false
    {
        try {
            return $this->periodRepository->getPeriods();
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getWalletReportsByPeriod(array $data): false|array
    {
        $reports = [
            'general' => 0,
            'bonus' => 0,
            'travel' => 0,
        ];

        if (! isset($data['period_id'])) {
            return $reports;
        }

        try {
            foreach (WalletTypeEnum::cases() as $walletType) {
                $reports[strtolower($walletType->name)] = $this->transactionRepository->getPeriodSentBonusesByWallet(
                    $data['period_id'],
                    $walletType->value
                );
            }

            return $reports;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getTotalOrderAmountByDate(array $data): false|array
    {
        try {
            $reports['general'] = $this->transactionRepository->getTotalOrderAmountByDate(
                $data,
                TransactionCurrencyTypeEnum::CU->value,
            );
            $reports['bonus'] = $this->transactionRepository->getTotalOrderAmountByDate(
                $data,
                TransactionCurrencyTypeEnum::GFT->value,
            );

            return $reports;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUsersWalletByType(array $filters): LengthAwarePaginator|false
    {
        try {
            $formattedFilters = ($this->getUserWalletByTypeRequestFormatter)($filters);

            return $this->userRepository->getUsersWalletByType($formattedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function bulkWithdrawAmount(array $filters): bool|array
    {
        $formattedFilters = ($this->getUserWalletByTypeRequestFormatter)($filters);
        if (! $filters['is_percent']) {
            $notValidUserIds = $this->userRepository->getNotValidUserIds($formattedFilters);
            if ($notValidUserIds) {
                return $notValidUserIds;
            }

        }
        $userIds = $this->userRepository->bulkWithdrawAmount($formattedFilters);
        $withdrawalAmount = $formattedFilters->getWithdrawalAmount();
        $walletType = $formattedFilters->getWalletType();
        $userIdTo = auth()->id();
        $wallet = $this->walletRepository->firstWhere([
            'type' => $walletType,
            'user_id' => $userIdTo,
        ]);
        $currency = $this->siteCurrencyRepository->find($wallet->site_currency_id);
        $data['currency_type'] = TransactionCurrencyTypeEnum::valueFromLabel($currency->name);
        $totalAmount = 0;
        $transactionAmount = 0;
        try {
            DB::beginTransaction();
            foreach ($userIds as $userId) {
                $userWallet = $this->walletRepository->firstWhere([
                    'user_id' => $userId,
                    'type' => $walletType,
                ]);
                $amount = $userWallet->amount - $withdrawalAmount;
                $transactionAmount = $withdrawalAmount;
                if ($filters['is_percent']) {
                    $amount = $userWallet->amount - ($withdrawalAmount * $userWallet->amount / 100);
                    $transactionAmount = ($withdrawalAmount * $userWallet->amount) / 100;
                }
                $this->walletRepository->updateWhere(
                    [
                        'type' => $walletType,
                        'user_id' => $userId,
                    ],
                    [
                        'amount' => $amount,
                    ]
                );

                $this->walletRepository->updateWhere(
                    [
                        'type' => $walletType,
                        'user_id' => $userIdTo,
                    ],
                    [
                        'amount' => DB::raw("amount + $transactionAmount"),
                    ]
                );
                $this->transactionRepository->create([
                    'user_id_from' => $userId,
                    'user_id_to' => $userIdTo,
                    'wallet_id_from' => $userWallet->id,
                    'wallet_id_to' => $wallet->id,
                    'amount' => $transactionAmount,
                    'type' => TransactionTypeEnum::E_WALLET->value,
                    'wallet_type' => $walletType,
                    'currency_type' => $data['currency_type'],
                    'description' => $filters['description'],
                ]);
                $totalAmount += $transactionAmount;
            }
            $this->accountActivityService->createGroupTransferActivity(
                AccountActivityTrackingTypeEnum::GROUP_WITHDRAWAL->value,
                $transactionAmount,
                $totalAmount,
                $currency->name,
                $filters['description']
            );
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportWithdrawGroupPartners(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getUserWalletByTypeRequestFormatter)($filters);
            $user = auth()->user();

            dispatch(new ExportGroupWithdrawalPartnerJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserQualifications(array $filters): LengthAwarePaginator|false
    {
        try {
            $formattedFilters = ($this->getUserQualificationRequestFormatter)($filters);

            return $this->userRepository->getUserQualifications($formattedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function transferToUsersFromAdmin(array $filters): int
    {
        try {
            $formattedFilters = ($this->getUserQualificationRequestFormatter)($filters);
            $receiverIds = $this->userRepository->getReceiverIdsForTransfer($formattedFilters);
            $amount = $formattedFilters->getAmount();
            $senderId = auth()->id();
            $walletType = $formattedFilters->getWalletType();
            $senderWallet = $this->walletRepository->firstWhere([
                'user_id' => $senderId,
                'type' => $walletType,
            ]);
            $fullTransferAmount = count($receiverIds) * $amount;

            if ($senderWallet->amount < $fullTransferAmount) {
                return ResponseAlias::HTTP_CONFLICT;
            }
            $currency = $this->siteCurrencyRepository->find($senderWallet->site_currency_id);
            $currencyType = TransactionCurrencyTypeEnum::valueFromLabel($currency->name);

            DB::beginTransaction();
            foreach ($receiverIds as $receiverId) {
                $receiverWallet = $this->walletRepository->firstWhere([
                    'user_id' => $receiverId,
                    'type' => $walletType,
                ]);
                $receiverWallet->update(['amount' => DB::raw("amount + $amount")]);
                $this->transactionRepository->create([
                    'user_id_from' => $senderId,
                    'user_id_to' => $receiverId,
                    'wallet_id_from' => $senderWallet->id,
                    'wallet_id_to' => $receiverWallet->id,
                    'amount' => $amount,
                    'type' => TransactionTypeEnum::E_WALLET->value,
                    'wallet_type' => $walletType,
                    'currency_type' => $currencyType,
                    'description' => $filters['description'],
                ]);
                $this->notificationService->createNotification($receiverWallet->user, NotificationTypeEnum::CREDITING_FUNDS_TO_ALL_WALLETS->value);
            }
            $senderWallet->update(['amount' => DB::raw("amount - $fullTransferAmount")]);
            $this->accountActivityService->createGroupTransferActivity(
                AccountActivityTrackingTypeEnum::GROUP_TRANSFER->value,
                $amount,
                $fullTransferAmount,
                $currency->name,
                $filters['description']
            );
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    public function exportReceiverGroupPartners(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getUserQualificationRequestFormatter)($filters);
            $user = auth()->user();

            dispatch(new ExportGroupTransferPartnerJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function calculateAmountByPercent(array $filters): float|false
    {
        try {
            $formattedFilters = ($this->getUserWalletByTypeRequestFormatter)($filters);
            $userIds = $this->userRepository->bulkWithdrawAmount($formattedFilters);
            $walletType = $formattedFilters->getWalletType();
            $withdrawalAmount = $formattedFilters->getWithdrawalAmount();
            $amount = 0;
            foreach ($userIds as $userId) {
                $userWallet = $this->walletRepository->firstWhere([
                    'user_id' => $userId,
                    'type' => $walletType,
                ]);
                $amount += ($withdrawalAmount * $userWallet->amount) / 100;
            }

            return $amount;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function blockStorePage(array $data): bool
    {
        try {
            $isAvailable = ! $data['is_closed'];
            $usersList = $data[$isAvailable ? 'close_for' : 'open_for'] ?? [];

            DB::beginTransaction();
            $this->pageSettingRepository->updateOrCreate(
                ['type' => PageTypeEnum::STORE->value],
                ['is_available' => $isAvailable]
            );

            $this->userSettingsRepository->toggleUsersStorePageAvailability($usersList, $isAvailable);
            $activityType = $isAvailable ? AccountActivityTrackingTypeEnum::OPEN_STORE->value : AccountActivityTrackingTypeEnum::CLOSE_STORE->value;
            $this->accountActivityService->createStoreSettingsActivity($activityType);
            foreach ($usersList as $userId) {
                $activityType = $isAvailable ? AccountActivityTrackingTypeEnum::OPEN_STORE_FOR->value : AccountActivityTrackingTypeEnum::CLOSE_STORE_FOR->value;
                $user = $this->userRepository->find($userId);
                $this->accountActivityService->createStoreSettingsOpenForActivity($activityType, $user);
            }
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function checkStorePageAvailability(): false|array
    {
        try {
            $pageSetting = $this->pageSettingRepository->firstWhere(['type' => PageTypeEnum::STORE->value]);
            $isAvailable = ! ($pageSetting->is_available ?? false);
            $data['users'] = $this->userSettingsRepository->UsersStorePageAvailability($isAvailable);
            $data['is_available'] = $pageSetting->is_available ?? true;

            return $data;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createBlockUserWalletActivity(int $walletId, bool $action): void
    {
        $wallet = $this->walletRepository->find($walletId);
        $type = $action ? AccountActivityTrackingTypeEnum::UNBLOCK_USER_WALLET->value : AccountActivityTrackingTypeEnum::BLOCK_USER_WALLET->value;

        $this->accountActivityService->createBlockUserWalletActivity($wallet, $type);
    }
}
