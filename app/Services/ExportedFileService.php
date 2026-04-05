<?php

namespace App\Services;

use App\Enums\BonusTypeEnum;
use App\Enums\DeliveryPaidByEnum;
use App\Enums\ExportedFileStatusEnum;
use App\Enums\ExportedFileTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Enums\PaymentStatus;
use App\Enums\Rank\RanksEnum;
use App\Enums\RoleEnum;
use App\Enums\StockOrderStatusEnum;
use App\Enums\StockTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\UserActivityEnum;
use App\Enums\WalletTypeEnum;
use App\Enums\WithdrawRequestStatusEnum;
use App\Enums\WithdrawRequestTypeEnum;
use App\Exports\BonusListExport;
use App\Exports\BranchStockBalanceExport;
use App\Exports\CombinedOrderExport;
use App\Exports\CombinedOrderForDeliveryAccountExport;
use App\Exports\DeliveryOrderExport;
use App\Exports\DeliveryWithdrawRequestExport;
use App\Exports\DeliveryWithdrawRequestOrderExport;
use App\Exports\FinanceOperationsExport;
use App\Exports\GeneralStockTransactionExport;
use App\Exports\GroupTransferPartnerExport;
use App\Exports\GroupWithdrawalPartnerExport;
use App\Exports\OrderExport;
use App\Exports\OrderForDeliveryAccountExport;
use App\Exports\PeriodExport;
use App\Exports\ProductsFromBranchStockExport;
use App\Exports\StaticTranslationExport;
use App\Exports\StockAnalyticsExport;
use App\Exports\StockAnalyticsWithCurrencyExport;
use App\Exports\StockOrderExport;
use App\Exports\UserExport;
use App\Exports\UserWalletExport;
use App\Formatters\Interfaces\GeneralStockTransactionRequestFormatterInterface;
use App\Formatters\Interfaces\GetBranchStockBalanceRequestFormatterInterface;
use App\Formatters\Interfaces\GetCombinedOrderRequestFormatterInterface;
use App\Formatters\Interfaces\GetCombinedOrdersForDeliveryAccountRequestFormatterInterface;
use App\Formatters\Interfaces\GetDeliveryWithdrawRequestRequestFormatterInterface;
use App\Formatters\Interfaces\GetExportedFileRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrdersForDeliveryAccountRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductFromBranchStockRequestFormatterInterface;
use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;
use App\Formatters\Interfaces\GetStockOrderRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserQualificationRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWalletByTypeRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;
use App\Formatters\Interfaces\PartnerWalletsForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\FinanceOperationRequestFormatterInterface;
use App\Repository\CombinedOrderRepositoryInterface;
use App\Repository\DeliveryWithdrawRequestRepositoryInterface;
use App\Repository\ExportedFileRepositoryInterface;
use App\Repository\LanguageRepositoryInterface;
use App\Repository\Mongo\UserPeriodHistoryRepositoryInterface;
use App\Repository\OrderProductColorLogRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\ProductStockTransactionRepositoryInterface;
use App\Repository\StockOrderRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Traits\CalculateWithdrawRequestsAmountTrait;
use App\Traits\DetectsOrderCurrency;
use App\Traits\RoundsFloats;
use App\Traits\TransformAnalyticsCollectionTrait;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

final readonly class ExportedFileService
{
    use RoundsFloats, DetectsOrderCurrency, TransformAnalyticsCollectionTrait, CalculateWithdrawRequestsAmountTrait;

    public function __construct(
        private ExportedFileRepositoryInterface $exportedFileRepository,
        private UserRepositoryInterface $userRepository,
        private OrderRepositoryInterface $orderRepository,
        private CombinedOrderRepositoryInterface $combinedOrderRepository,
        private ProductStockTransactionRepositoryInterface $productStockTransactionRepository,
        private StockOrderRepositoryInterface $stockOrderRepository,
        private PeriodRepositoryInterface $periodRepository,
        private UserPeriodHistoryRepositoryInterface $userPeriodHistoryRepository,
        private StaticTranslationService $staticTranslationService,
        private LanguageRepositoryInterface $languageRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private GetExportedFileRequestFormatterInterface $getExportedFileRequestFormatter,
        private DeliveryWithdrawRequestRepositoryInterface $deliveryWithdrawRequestRepository,
        private StockRepositoryInterface $stockRepository,
        private ProductColorRepositoryInterface $productColorRepository,
        private OrderProductColorLogRepositoryInterface $orderProductColorLogRepository,
        private FinanceOperationRequestFormatterInterface $financeOperationRequestFormatter,
    ) {}

    private function initializeExportFile(object $user, string $type, string $fileNamePrefix, string $storagePathConfigKey): array
    {
        $fileName = $fileNamePrefix . now()->format('Y_m_d_H_i_s') . '.xlsx';
        $filePath = config($storagePathConfigKey) . $fileName;

        $file = $this->exportedFileRepository->create([
            'user_id' => $user->id,
            'type' => $type,
            'status' => ExportedFileStatusEnum::RUNNING->value,
            'file' => $filePath,
        ]);

        return [$file, $filePath];
    }

    private function finalizeExportFile($file, string $filePath): void
    {
        $fileSize = filesize(storage_path('app/public/' . $filePath));
        $file->update([
            'status' => ExportedFileStatusEnum::COMPLETED->value,
            'size' => $fileSize,
        ]);
    }

    private function failExportFile($file): void
    {
        $file->update([
            'status' => ExportedFileStatusEnum::FAILED->value,
        ]);
    }

    public function exportUsers(GetUserWithChildrenRequestFormatterInterface $formatterFilters, object $user, $filters): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::USER->value,
            'users_',
            'export.user_export_storage_path',
        );

        try {
            $periodId = $formatterFilters->getPeriodId();
            $childrenSsids = array_column($this->userRepository->getChildrenByUser($user->ssid), 'ssid');

            if ($periodId) {
                $periodStartDate = $this->periodRepository->find($periodId)->start_date;
                $formattedData = $this->getUsersFromOldPeriods($formatterFilters, $user->ssid, $filters, $periodStartDate, $childrenSsids);
            } else {
                $currentPeriodStartDate = $this->periodRepository->getCurrentPeriodStartDate();
                $formattedData = $this->getUsersFromCurrentPeriod($formatterFilters, $user, $currentPeriodStartDate, $filters);
            }

            Excel::store(new UserExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function getUsersFromOldPeriods(
        GetUserWithChildrenRequestFormatterInterface $formatterFilters,
        int $userSsid,
        array $filters,
        $periodStartDate,
        array $childrenSsids
    ): array {
        $users = array_map(fn($u) => (array) $u, $this->userPeriodHistoryRepository
            ->getUserWithChildrenForExportInArchive($formatterFilters, $userSsid, $filters, $periodStartDate, $childrenSsids)
            ->toArray());

        $isShouldBuildTree = !(count($filters) > 1);

        return $this->buildAndExportUsersTree($users, $userSsid,  true, $isShouldBuildTree);
    }

    private function getUsersFromCurrentPeriod(
        GetUserWithChildrenRequestFormatterInterface $formatterFilters,
        object $user,
        $currentPeriodStartDate,
        array $filters
    ): array {
        $users = collect(
            $this->userRepository->getUserWithChildrenForExport($formatterFilters, $user, $currentPeriodStartDate, $filters)
        )->map(fn ($u) => (array) $u)->toArray();

        $isShouldBuildTree = !(count($filters) > 0);

        return $this->buildAndExportUsersTree($users, $user->ssid, false, $isShouldBuildTree);
    }

    public function exportOrders(GetOrderListForPartnerRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::ORDER->value,
            'orders_',
            'export.order_export_storage_path',
        );

        try {
            $data = $this->orderRepository->getOrdersForExport($filters, $user->id);
            $this->exportOrderRow($data, $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportAdminOrders(GetOrderListForAdminRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::ORDER->value,
            'orders_',
            'export.order_export_storage_path',
        );

        try {
            $data = $this->orderRepository->getAdminOrdersForExport($filters);
            $this->exportOrderRow($data, $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportUsersWalletsForAdmin(
        PartnerWalletsForAdminRequestFormatterInterface $filters,
        object $user
    ): void {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::USER_WALLET->value,
            'users_wallet_',
            'export.user_wallet_export_storage_path',
        );

        try {
            $data = $this->userRepository->getPartnerWalletsForAdminExport($filters)->toArray();

            $formattedData = array_map(function ($item) {
                return [
                    $item['ssid'] ?? '',
                    $item['name'] ?? '',
                    $item['settings']['local_region']['name'] ?? '',
                    $item['wallet'][0]['amount'] ?? 0,
                    $item['wallet'][1]['amount'] ?? 0,
                    $item['wallet'][2]['amount'] ?? 0,
                ];
            }, $data);

            Excel::store(new UserWalletExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

public function exportFinanceOperation(
        FinanceOperationRequestFormatterInterface $filters,
        object $user
    ): void {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::FINANCE_OPERATIONS->value,
            'finance_operations_',
            'export.finance_operations_export_storage_path',
        );

        try {
            $data = $this->transactionRepository->getTransactionsForExport($filters)->toArray();
            $formattedData = array_map(function ($item) {
                return [
                    $item['id'],
                    (isset($item['user_id_from'])
                        ? ($item['user_id_from']['name'] ?? ' ') . '/ ID ' . ($item['user_id_from']['ssid'] ?? ' ')
                        : ' '),
                    (isset($item['user_id_to'])
                        ? ($item['user_id_to']['name'] ?? ' ') . '/ ID ' . ($item['user_id_to']['ssid'] ?? ' ')
                        : ' '),
                    $item['description'] ?? '',
                    $item['amount'] ?? '',
                    $item['wallet_id_from']['amount'] ?? '',
                    $item['wallet_id_to']['amount'] ?? '',
                    TransactionCurrencyTypeEnum::from($item['currency_type'])->label() ?? '',
                    $item['created_at'] ?? '',
                ];
            }, $data);

            Excel::store(new FinanceOperationsExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }
    public function exportWithdrawGroupPartners(GetUserWalletByTypeRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::GROUP_WITHDRAW->value,
            'group_withdraw_',
            'export.group_withdraw_storage_path',
        );

        try {
            $data = $this->userRepository->getUsersWalletByTypeExport($filters)->toArray();

            $formattedData = array_map(function ($item) {
                return [
                    $item['ssid'] ?? '',
                    $item['name'] ?? '',
                    WalletTypeEnum::from($item['wallet'][0]['type'])->label() ?? '',
                    $item['wallet'][0]['amount'] ?? 0,
                ];
            }, $data);

            Excel::store(new GroupWithdrawalPartnerExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportTransferGroupPartners(GetUserQualificationRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::GROUP_TRANSFER->value,
            'group_transfer_',
            'export.group_transfer_storage_path',
        );

        try {
            $data = $this->userRepository->getUsersQualificationByFilterExport($filters)->toArray();

            $formattedData = array_map(function ($item) {
                return [
                    $item['ssid'] ?? '',
                    $item['name'] ?? '',
                    $item['point'] ?? '',
                    $item['qualification']['pgv'] ?? '',
                    $item['qualification']['tgv'] ?? '',
                ];
            }, $data);

            Excel::store(new GroupTransferPartnerExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportCombinedOrders(GetCombinedOrderRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::COMBINED_ORDER->value,
            'combined_order_',
            'export.combined_order_storage_path',
        );

        try {
            $data = $this->combinedOrderRepository->getCombinedOrderByFilterExport($filters)->toArray();

            $formattedData = array_map(function ($item) {
                $ordersCollection = collect($item['orders']);

                return [
                    $item['id'],
                    $item['created_at'],
                    $ordersCollection->pluck('id')->implode(', '),
                    OrderStatusEnum::from($item['status'])->label(),
                    $item['shipping_amount'],
                    $ordersCollection->sum(fn ($order) => collect($order['transactions'])->sum('total_cu_amount')),
                    $ordersCollection->sum(fn ($order) => collect($order['transactions'])->sum('total_gft_amount')),
                    $ordersCollection->sum(fn ($order) => $order['order_owing_amount'] + $order['shipping_owing_amount']),
                    $item['user']['name'],
                    $item['user']['ssid'],
                    $item['phone_number'],
                    $item['local_country']['name'],
                    $item['local_region']['name'],
                    $item['address'],
                    $item['info'],
                ];
            }, $data);

            Excel::store(new CombinedOrderExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportGeneralStockTransactions(
        GeneralStockTransactionRequestFormatterInterface $filters,
        object $user
    ): void {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::GENERAL_STOCK_TRANSACTION->value,
            'general_stock_transaction_',
            'export.general_stock_transaction_storage_path',
        );

        try {
            $data = $this->productStockTransactionRepository->getGeneralStockTransactionsForExport($filters);

            $formattedData = collect($data)->map(function ($item) {
                return [
                    $item->productColor->code,
                    $item->productColor->translations[0]?->color_name,
                    $item->created_at,
                    $item->stockIdFrom ? null : (int) $item->count,
                    $item->stockIdFrom ? (int) $item->count : null,
                    $item->stockIdTo->user->name ?? ucfirst(StockTypeEnum::tryFrom($item->stockIdTo->type)->label()),
                    $item->stockIdFrom->count ?? $item->stockIdTo->count,
                ];
            })->toArray();

            Excel::store(new GeneralStockTransactionExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportStockOrders(GetStockOrderRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::STOCK_ORDER->value,
            'stock_order_',
            'export.stock_order_storage_path',
        );

        try {
            $data = $this->stockOrderRepository->getStockOrdersForExport($filters);

            $formattedData = $data->map(function ($item) {
                $userName = $item->user->name ?? '';
                $userSsid = $item->user->ssid ?? '';
                $userInfo = trim($userName . ', ' . $userSsid);

                return [
                    $item->id,
                    $userInfo !== ',' ? $userInfo : 'Store',
                    $item->created_at,
                    ucfirst(StockOrderStatusEnum::from($item->status)->label()),
                    $item->total_amount,
                ];
            })->toArray();

            Excel::store(new StockOrderExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportPeriods(object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::PERIOD->value,
            'period_',
            'export.period_storage_path',
        );

        try {
            $adminId = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')])->id;
            $data = $this->periodRepository->getPeriodsForExport($adminId);

            $formattedData = collect($data)->map(function ($item) {
                return [
                    $item->id,
                    $item->name,
                    $item->start_date,
                    $item->end_date,
                    $item->histories[0]->tgv ?? 0,
                ];
            })->toArray();

            Excel::store(new PeriodExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportStaticTranslations(array $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::STATIC_TRANSLATIONS->value,
            'static_translation_',
            'export.static_translation_storage_path',
        );

        try {
            $data = $this->staticTranslationService->getStaticTranslationForExport($filters);

            $formattedData = collect($data)->map(function ($item) {
                return [
                    $item[0]['content'],
                    $item[1]['content'] ?? '',
                ];
            })->toArray();

            $primaryLanguageName = $this->languageRepository->firstWhere(['locale' => $filters['primary_language_code']])->name;
            $secondaryLanguageName = $this->languageRepository->firstWhere(['locale' => $filters['secondary_language_code']])->name;

            Excel::store(new StaticTranslationExport($formattedData, $primaryLanguageName, $secondaryLanguageName), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function exportListOfBonuses(int $periodId, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::BONUS_LIST->value,
            'bonus_list_',
            'export.bonus_list_storage_path',
        );

        try {
            $data = $this->transactionRepository->getListOfBonusesForExport($periodId, $user->id);

            $formattedData = collect($data)->map(function ($item) {
                return [
                    $item->description,
                    $item->amount . ' ' . TransactionCurrencyTypeEnum::from($item->currency_type)->label() . ' ' . BonusTypeEnum::from($item->bonus_type)->label(),
                    $item->created_at,
                ];
            })->toArray();

            Excel::store(new BonusListExport($formattedData), '/public/' . $filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function getExportedFiles(array $filters): object|false
    {
        try {
            $formattedFilters = ($this->getExportedFileRequestFormatter)($filters);

            return $this->exportedFileRepository->getExportedFiles(auth()->id(), $formattedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(int $exportedFileId): bool
    {
        try {
            $this->exportedFileRepository->delete($exportedFileId);

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function exportDeliverAccountOrders(GetOrdersForDeliveryAccountRequestFormatterInterface $filters, object $user, array $multipleOrderNumbers): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::ORDER->value,
            'orders_delivery_',
            'export.order_export_storage_path',
        );

        try {
            $data = $this->orderRepository->getDeliveryAccountOrdersForExport($filters, $user->id, $multipleOrderNumbers);
            $formattedData = [];

            foreach ($data as $item) {
                $item->currency = $this->getOrderCurrency($item);

                $formattedData[] = [
                    $item->id ?? '',
                    $item->created_at ?? '',
                    $item->user?->name.' | '.$item->user?->ssid ?? '',
                    $item->statusChangeHistory->first()?->created_at,
                    $item->setting->localRegion->name ?? '',
                    rtrim(collect($item->currency)->map(fn ($currency) => trim($currency))->implode('/'), '/'),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $item->setting->local_country_id,
                        getDeliveryPaidByWebsite($item)
                    ) . ' ' . getConvertedCurrencyCode($item->setting->localCountry),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $item->setting->local_country_id,
                        getOwingDeliveryFee($item)
                    ) . ' ' . getConvertedCurrencyCode($item->setting->localCountry),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $item->setting->local_country_id,
                        $item->order_owing_amount
                    ) . ' ' . getConvertedCurrencyCode($item->setting->localCountry),

                    (! (int) $item->order_owing_amount && ! (int) $item->shipping_owing_amount)
                        ? PaymentStatus::PAID->label()
                        : PaymentStatus::NOT_PAID->label(),
                    OrderStatusEnum::from($item->status)->label() ?? '',
                ];
            }

            Excel::store(new OrderForDeliveryAccountExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    public function exportDeliverAccountCombinedOrders(GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $filters, object $user, array $multipleOrderNumbers): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::ORDER->value,
            'combined_orders_delivery_',
            'export.combined_order_export_storage_path',
        );

        try {
            $data = $this->combinedOrderRepository->getDeliveryAccountCombinedOrdersForExport($filters, $user->id, $multipleOrderNumbers);
            $formattedData = [];

            foreach ($data as $item) {
                $mainOrder = $item->mainOrder;
                $item->currency = $this->getOrderCurrency($mainOrder);
                $ordersCollection = collect($item['orders']);

                $formattedData[] = [
                    $item['id'],
                    $item['created_at'],
                    $ordersCollection->pluck('id')->implode(', '),

                    $mainOrder->statusChangeHistory->first()?->created_at,
                    $mainOrder->setting->localRegion->name ?? '',
                    rtrim(collect($mainOrder->currency)->map(fn ($currency) => trim($currency))->implode('/'), '/'),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $mainOrder->setting->local_country_id,
                        getDeliveryPaidByWebsite($mainOrder)
                    ) . ' ' . getConvertedCurrencyCode($mainOrder->setting->localCountry),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $mainOrder->setting->local_country_id,
                        getOwingDeliveryFee($mainOrder)
                    ) . ' ' . getConvertedCurrencyCode($mainOrder->setting->localCountry),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $mainOrder->setting->local_country_id,
                        $mainOrder->order_owing_amount
                    ) . ' ' . getConvertedCurrencyCode($mainOrder->setting->localCountry),

                    (! (int) $mainOrder->order_owing_amount && ! (int) $mainOrder->shipping_owing_amount)
                        ? PaymentStatus::PAID->label()
                        : PaymentStatus::NOT_PAID->label(),
                    OrderStatusEnum::from($mainOrder->status)->label() ?? '',
                ];
            }

            Excel::store(new CombinedOrderForDeliveryAccountExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    public function exportDeliveryWithdrawRequests(GetDeliveryWithdrawRequestRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::ORDER->value,
            'delivery_withdraw_request_',
            'export.order_export_storage_path',
        );

        try {
            if ($user->hasRole(RoleEnum::DELIVERY_ACCOUNT->label())) {
                $filters->deliveryId = $user->id;
            }

            $withField = $filters->type === WithdrawRequestTypeEnum::FOR_ORDER->value
                ?  'payForWithdrawOrders'
                :  'payForDeliveryOrders';

            $data = $this->deliveryWithdrawRequestRepository->deliveryWithdrawRequestForExport($filters, $withField);
            $formattedData = [];

            foreach ($data as $item) {
                $order = $item->{$withField}->first();

                if (!$order) {
                    continue;
                }

                $formattedData[] = [
                    $item->created_at->format('Y-m-d') ?? '',
                    $item->delivery->name,
                    $item->type === WithdrawRequestTypeEnum::FOR_ORDER->value
                        ? $this->roundValues(convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $user->setting?->local_country_id,
                        $item->{$withField}->first()->order_owing_amount))
                        . ' '
                        . getConvertedCurrencyCode($user->setting?->localCountry)
                        : $this->roundValues(convertSiteCurrencyToEGP(
                            TransactionCurrencyTypeEnum::CU->label(),
                            $user->setting?->local_country_id,
                            $this->calculateWithdrawAmount($item, $withField, WithdrawRequestTypeEnum::FOR_DELIVERY->value))) . ' '
                        . getConvertedCurrencyCode($user->setting?->localCountry),
                    $item->comment ?? '',
                    WithdrawRequestStatusEnum::from($item->status)->label() ?? '',
                    WithdrawRequestTypeEnum::from($item->type)->label() ?? '',
                ];
            }

            Excel::store(new DeliveryWithdrawRequestExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    public function exportDeliveryWithdrawRequestOrders(int $deliveryWithdrawRequestId, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::ORDER->value,
            'delivery_withdraw_request_orders_',
            'export.order_export_storage_path',
        );

        try {
            $deliveryWithdrawRequest = $this->deliveryWithdrawRequestRepository->find($deliveryWithdrawRequestId);

            $formattedData = [];

            foreach ($deliveryWithdrawRequest->orders as $item) {
                $formattedData[] = [
                    $item->id,
                    $item->combined_order_id,
                    $item->user?->name.' | '.$item->user?->ssid ?? '',
                    $deliveryWithdrawRequest->type == WithdrawRequestTypeEnum::FOR_ORDER->value
                        ? $this->roundValues(convertSiteCurrencyToEGP(
                            TransactionCurrencyTypeEnum::CU->label(),
                            $user->setting?->local_country_id,
                            $item->order_owing_amount)) . ' '
                        . getConvertedCurrencyCode($user->setting?->localCountry)
                        : $this->roundValues(convertSiteCurrencyToEGP(
                            TransactionCurrencyTypeEnum::CU->label(),
                            $user->setting?->local_country_id,
                            getDeliveryPaidByWebsite($item))) . ' '
                        . getConvertedCurrencyCode($user->setting?->localCountry),
                    WithdrawRequestTypeEnum::from($item->type)->label() ?? '',
                ];
            }

            Excel::store(new DeliveryWithdrawRequestOrderExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    public function exportBranchStockBalances(GetBranchStockBalanceRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::BRANCH_STOCK_BALANCE->value,
            'branch_stock_balance_',
            'export.branch_stock_storage_path',
        );

        try {
            $data = $this->stockRepository->getBranchStockBalancesForExport($filters, $user->id);

            $formattedData = [];
            foreach ($data as $item) {
                $formattedData[] = [
                    $item->productColor->code,
                    $item->productColor->translations->first()?->color_name,
                    $item->productColor->product->brand->translations->first()?->name,
                    $item->main_stock,
                    $item->pickup_stock,
                    $item->total_stock,
                ];
            }

            Excel::store(new BranchStockBalanceExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    public function exportDeliveryOrders(GetOrdersForDeliveryAccountRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::ORDER->value,
            'delivery_order_',
            'export.order_export_storage_path',
        );


        try {
            $data = $this->orderRepository->getDeliveryOrderForExport($filters);
            $formattedData = [];

            foreach ($data as $item) {
                $item->currency = $this->getOrderCurrency($item);

                $formattedData[] = [
                    $item->id,
                    $item->created_at,
                    $item->delivery?->name,
                    $item->user?->name.' | '.$item->user?->ssid,
                    $item->statusChangeHistory->first()?->created_at,
                    $item->setting->localRegion?->name,
                    rtrim(collect($item->currency)->map(fn ($currency) => trim($currency))->implode('/'), '/'),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $item->setting->local_country_id,
                        getDeliveryPaidByWebsite($item)
                    ) . ' ' . getConvertedCurrencyCode($item->setting->localCountry),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $item->setting->local_country_id,
                        getOwingDeliveryFee($item)
                    ) . ' ' . getConvertedCurrencyCode($item->setting->localCountry),

                    convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $item->setting->local_country_id,
                        $item->order_owing_amount
                    ) . ' ' . getConvertedCurrencyCode($item->setting->localCountry),

                    (! (int) $item->order_owing_amount && ! (int) $item->shipping_owing_amount)
                        ? PaymentStatus::PAID->label()
                        : PaymentStatus::NOT_PAID->label(),
                    OrderStatusEnum::from($item->status)->label(),
                ];
            }

            Excel::store(new DeliveryOrderExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    public function exportProductsFromBranchStock(
        GetProductFromBranchStockRequestFormatterInterface $filters,
        object $user
    ): void {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::BRANCH_STOCK_BALANCE->value,
            'branch_stock_products_',
            'export.branch_stock_storage_path',
        );

        try {
            $data = $this->stockRepository->getProductsFromBranchStockForExport($filters);

            $formattedData = [];
            foreach ($data as $item) {
                $formattedData[] = [
                    $item->productColor->id,
                    $item->productColor->translations->first()?->color_name,
                    $item->productColor->code,
                    $item->productColor->product->brand->translations->first()?->name,
                    $this->roundValues(convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $user->setting?->local_country_id,
                        $item->productColor->product->price_cu
                    )).' / '.$item->productColor->product->point,
                    $this->roundValues(convertSiteCurrencyToEGP(
                        TransactionCurrencyTypeEnum::CU->label(),
                        $user->setting?->local_country_id,
                        $item->productColor->product->price_cu * ((float) $item->main_stock + (float) $item->pickup_stock),
                    )),
                    $item->productColor->product->point * ((float) $item->main_stock + (float) $item->pickup_stock),
                    ((float) $item->main_stock + (float) $item->pickup_stock),
                ];
            }

            Excel::store(new ProductsFromBranchStockExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    private function buildUserTree(array $indexed, int $parentSsid): array {
        $branch = [];

        foreach ($indexed as $user) {
            if (($user['parent_ssid'] ?? null) == $parentSsid) {
                $user['children'] = $this->buildUserTree($indexed, $user['ssid']);
                $branch[] = $user;
            }
        }

        return $branch;
    }

    private function flattenUserTree(array $nodes, int $depth = 1): array {
        $result = [];

        foreach ($nodes as $node) {
            $node['level'] = $depth;
            $result[] = $node;

            if (!empty($node['children'])) {
                $result = array_merge($result, $this->flattenUserTree($node['children'], $depth + 1));
            }
        }

        return $result;
    }

    private function buildAndExportUsersTree(array $users, int $rootSsid, bool $isArchive, bool $shouldBuildTree): array
    {
        $flatUsers = $users;

        if ($shouldBuildTree) {
            $usersBySsid = collect($users)->keyBy('ssid')->toArray();

            $tree = [];
            if (isset($usersBySsid[$rootSsid])) {
                $rootUser = $usersBySsid[$rootSsid];
                $rootUser['children'] = $this->buildUserTree($usersBySsid, $rootSsid);
                $tree[] = $rootUser;
            }

            $flatUsers = $this->flattenUserTree($tree);
        }

        $flatUsers = is_array($flatUsers) ? $flatUsers : [];

        return array_map(function ($item) use ($isArchive) {
            if ($isArchive) {
                $pv = $item['pv'] ?? $item['point'] ?? 0;

                if (($item['retired'] ?? 0) == 1) {
                    $activity = 2;
                } elseif ($pv >= config('ecoway-conf.success_point')) {
                    $activity = 0;
                } else {
                    $activity = 1;
                }
            } else {
                $activity = $item['activity'] ?? null;
            }

            return [
                $item['ssid'] ?? '',
                $item['name'] ?? '',
                $item['level'] ?? '',
                $item['parent_ssid'] ?? '',
                UserActivityEnum::tryFrom($activity)?->label() ?? '',
                RanksEnum::tryFrom($item['rank_id'] ?? null)?->label() ?? '',
                $item['point'] ?? $item['pv'] ?? '',
                $item['pgv'] ?? '',
                $item['tgv'] ?? '',
                $item['email'] ?? '',
                $item['phone_number'] ?? '',
                $item['address'] ?? '',
            ];
        }, $flatUsers);
    }

    private function exportOrderRow(Collection $data, string $filePath): void
    {
        $formattedData = [];

        foreach ($data as $item) {
            $item->currency = $this->getOrderCurrency($item);

            $formattedData[] = [
                $item->id ?? '',
                $item->created_at ?? '',
                OrderStatusEnum::from($item->status)->label() ?? '',
                $item->user->name ?? '',
                $item->user->ssid ?? '',
                rtrim(collect($item->currency)->map(fn ($currency) => trim($currency))->implode('/'), '/'),
                (string)(((float) $item->order_amount + (float) $item->shipping_amount)) ?? 0,
                $item->point ?? 0,
                $item->warehouse->name ?? 'Store',
                (string) ($item->combined_order_id ?
                    getMainOrderDeliveryFee($item->combinedOrder, $item->id) :
                    ($item->is_paid_for_delivery ? 0 : $item->shipping_owing_amount)) ?? 0,
                $item->order_amount ?? 0,
                (string) (($item->order_amount - $item->order_owing_amount) +
                    ($item->combined_order_id ?
                        getMainOrderDeliveryFee($item->combinedOrder, $item->id) :
                        ($item->is_paid_for_delivery ? 0 : $item->shipping_owing_amount))) ?? 0,
                $item->setting->localRegion->name ?? '',
                trim(
                    ($item->setting->street_name ?? '').
                    (isset($item->setting->apartment) ? ', '.$item->setting->apartment : '').
                    (isset($item->setting->floor) ? ', '.$item->setting->floor : '')
                ),
                $item->user->phone_number ?? '',
            ];
        }

        Excel::store(new OrderExport($formattedData), '/public/'.$filePath);
    }

    public function exportStockAnalytics(GetStockAnalyticsRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::STOCK_ANALYTICS->value,
            'stock_analytics_',
            'export.stock_analytics_storage_path',
        );

        try {
            $rawData = $this->productColorRepository->getStockAnalyticsForExport($filters);

            $transformed = $this->transformAnalyticsCollection(collect($rawData));

            $branchesArray = $this->userRepository
                ->getRoleUsers(RoleEnum::BRANCH_ACCOUNT->label())
                ->pluck('name', 'id')
                ->toArray();

            $branchesArray = ['-1' => 'STORE'] + $branchesArray;

            $formattedData = [];

            foreach ($transformed as $item) {
                $row = [
                    $item['product_color_code'] . ' ' . $item['product_name'] . ' ' . $item['product_color_name'],
                    $item['brand_name'],
                    $item['total_sold'],
                ];

                foreach (array_keys($branchesArray) as $branchId) {
                    $row[] = $item[$branchId] ?? 0;
                }

                $formattedData[] = $row;
            }

            Excel::store(new StockAnalyticsExport($formattedData, $branchesArray), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }

    public function exportStockAnalyticsWithCurrency(GetStockAnalyticsRequestFormatterInterface $filters, object $user): void
    {
        [$file, $filePath] = $this->initializeExportFile(
            $user,
            ExportedFileTypeEnum::STOCK_ANALYTICS->value,
            'stock_analytics_currency_',
            'export.stock_analytics_currency_storage_path',
        );

        try {
            $languageCode = $filters->getLanguageCode();
            $languageId = $this->languageRepository->firstWhere(['locale' => $languageCode])->id;
            $data = $this->orderProductColorLogRepository->getStockAnalyticsWithCurrencyForExport($filters, $languageId);

            $formattedData = [];
            foreach ($data as $item) {
                $formattedData[] = [
                    $item->product_name . ' #' . $item->product_color_name . ' #' . $item->product_color_code,
                    $item->brand_name ?? 'Unknown',
                    $item->branch_name ?? 'Unknown',
                    $item->total_sold ?? 0,
                    $item->cu_count ?? 0,
                    $item->gft_count ?? 0,
                ];
            }

            Excel::store(new StockAnalyticsWithCurrencyExport($formattedData), '/public/'.$filePath);
            $this->finalizeExportFile($file, $filePath);
        } catch (Exception $e) {
            $this->failExportFile($file);
            Log::error('error', ['message' => $e->getMessage()]);
        }
    }
}
