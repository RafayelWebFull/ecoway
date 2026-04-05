<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\CombineOrderValidStatusesEnum;
use App\Enums\CompletedOrderStatusEnum;
use App\Enums\DeliveryRequestAcceptedStatusEnum;
use App\Enums\OrderPaymentForType;
use App\Enums\OrderStatusEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\WithdrawRequestStatusEnum;
use App\Enums\WithdrawRequestTypeEnum;
use App\Formatters\Interfaces\GetOrderListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrdersForDeliveryAccountRequestFormatterInterface;
use App\Models\Order;
use App\Repository\OrderRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function __construct(
        Order $model
    ) {
        parent::__construct($model);
    }

    public function newQuery()
    {
        return $this->model->newQuery();
    }

    public function checkUserHaveOrdered(int $userId): bool
    {
        return $this->model->where('user_id', $userId)->exists();
    }

    public function getOrdersForPartner(
        GetOrderListForPartnerRequestFormatterInterface $filters,
        int $userId
    ): LengthAwarePaginator {
        $perPage = $filters->getPerPage();
        $query = $this->getPartnerOrdersForQuery($filters, $userId);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    private function getOrdersForQuery(GetOrderListForAdminRequestFormatterInterface $filters)
    {
        $ssidOrName = $filters->getSsidOrName();
        $orderNumber = $filters->getOrderNumber();
        $code = $filters->getCode();
        $currency = $filters->getCurrency();
        $startDate = $filters->getStartDate();
        $endDate = $filters->getEndDate();
        $status = $filters->getStatus();
        $notifyMe = $filters->getNotifyMe();
        $isPriority = $filters->getIsPriority();
        $combined = $filters->getCombined();
        $single = $filters->getSingle();
        $isValidForCombine = $filters->getIsValidForCombine();
        $branchId = $filters->getWarehouseId();
        $stockForBranch = $filters->getStockForBranch();
        $newEcowayStartDate = config('ecoway-conf.new_ecoway_start_date');

        return $this->model->newQuery()
            ->with(['combinedOrder', 'setting', 'user', 'transactions' => function ($query) {
                $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value);
            }])
            ->selectRaw('*, CASE WHEN created_at > ? THEN true ELSE false END AS is_available_invoice', [$newEcowayStartDate])
            ->when($branchId, function ($query) use ($branchId) {
                if ($branchId !== -1) {
                    $query->where('warehouse_id', $branchId);
                } else {
                    $query->whereNull('warehouse_id');
                }
            })
            ->when($ssidOrName !== null, function ($query) use ($ssidOrName) {
                $query->whereHas('user', function ($query) use ($ssidOrName) {
                    $query->where('name', 'LIKE', '%'.$ssidOrName.'%');
                    $query->orWhere('ssid', 'LIKE', '%'.$ssidOrName.'%');
                });
            })
            ->when($orderNumber !== null, function ($query) use ($orderNumber) {
                $query->where('id', 'LIKE', '%'.$orderNumber.'%');
            })
            ->when($code !== null, function ($query) use ($code) {
                $query->whereHas('orderLogs', function ($query) use ($code) {
                    $query->whereHas('productColor', function ($query) use ($code) {
                        $query->withTrashed()->where('code', $code);
                    });
                });
            })
            ->when($currency !== null, function ($query) use ($currency) {
                $this->applyCurrencyFilter($query, $currency);
            })
            ->when($startDate !== null, function ($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate !== null, function ($query) use ($endDate) {
                $query->where('created_at', '<=', $endDate);
            })
            ->when($status !== null, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($notifyMe !== null, function ($query) use ($notifyMe) {
                $query->where('notify_me', $notifyMe);
            })
            ->when($isPriority !== null, function ($query) use ($isPriority) {
                $query->whereHas('user', function ($query) use ($isPriority) {
                    $query->where('is_priority', $isPriority);
                });
            })
            ->when($combined !== null, function ($query) use ($combined) {
                if ($combined) {
                    $query->whereNotNull('combined_order_id');
                }
            })
            ->when($single !== null, function ($query) use ($single) {
                if ($single) {
                    $query->whereNull('combined_order_id');
                }
            })
            ->when($isValidForCombine, function ($query) {
                $query->whereIn('status', CombineOrderValidStatusesEnum::cases())
                    ->where('is_paid_for_delivery', false)
                    ->whereNull('combined_order_id')
                    ->whereColumn('shipping_amount', 'shipping_owing_amount');
            })
            ->when($stockForBranch !== null, function ($query) use ($stockForBranch) {
                $query->where('branch_stock_type', $stockForBranch);
            });
    }

    public function getOrders(
        GetOrderListForAdminRequestFormatterInterface $filters,
        ?int $branchId = null
    ): LengthAwarePaginator {
        $perPage = $filters->getPerPage();
        $query = $this->getOrdersForQuery($filters);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getOrdersForExport(
        GetOrderListForPartnerRequestFormatterInterface $filters,
        int $userId
    ) {
        $query = $this->getPartnerOrdersForQuery($filters, $userId);

        return $query->orderByDesc('created_at')->get();
    }

    public function getAdminOrdersForExport(
        GetOrderListForAdminRequestFormatterInterface $filters,
    ) {
        $query = $this->getOrdersForQuery($filters);

        return $query->orderByDesc('created_at')->get();
    }

    public function getSingleOrder(int $orderId, string $languageCode)
    {
        return $this->model->where('id', $orderId)->with([
            'transactions' => function ($query) {
                $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value);
            },
            'user',
            'orderLogs' => function ($query) use ($languageCode) {
                $query->with([
                    'productColor' => function ($query) use ($languageCode) {
                        $query->withTrashed()->with([
                            'translations' => function ($query) use ($languageCode) {
                                $query->when($languageCode, function ($query) use ($languageCode) {
                                    $query->whereHas('language', function ($query) use ($languageCode) {
                                        $query->where('locale', $languageCode);
                                    });
                                });
                            },
                            'promotionProducts'
                        ]);
                    },
                ]);
            },
            'combinedOrder',
            'setting',
            'statusChangeHistory' => function ($query) {
                $query->orderByDesc('created_at');
            },
            'promotionOrder.promotionProduct',
            'productColorTranslationHistories' => function ($query) use ($languageCode) {
                $query->whereHas('language', function ($query) use ($languageCode) {
                    $query->where('locale', $languageCode);
                });
            }])->first();
    }

    public function createChangeOrderStatusHistory(object $order, int $status, $description = null): object
    {
        return $order->statusChangeHistory()->create([
            'status' => $status,
            'description' => $description,
        ]);
    }

    public function getOrderListForCombine(int $orderNumber, ?int $branchId = null): object
    {
        return $this->model
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('warehouse_id', $branchId);
            })
            ->where('id', 'like', '%'.$orderNumber.'%')
            ->where('is_paid_for_delivery', false)
            ->whereNull('combined_order_id')
            ->whereColumn('shipping_amount', 'shipping_owing_amount')
            ->whereIn('status', array_column(CombineOrderValidStatusesEnum::cases(), 'value'))
            ->get();
    }

    public function checkActiveOrdersByRegion(int $localCountryRegionId): bool
    {
        return $this->model
            ->whereHas('setting', function ($setting) use ($localCountryRegionId) {
                $setting->where('local_country_region_id', $localCountryRegionId);
            })
            ->whereNotIn('status', [OrderStatusEnum::CANCELED->value, OrderStatusEnum::DELIVERED->value])
            ->exists();
    }

    public function getSelectedOrders(
        GetOrderListForAdminRequestFormatterInterface $filters
    ): array {
        $query = $this->getOrdersForQuery($filters);

        return $query->get()->pluck('id')->toArray();
    }

    public function getSelectedOrdersForWithdraw(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): array {
        $query = $this->getOrdersForDeliveryAccountQuery($filters, $deliveryId, $multipleOrderNumbers);

        return $query->get()->pluck('id')->toArray();
    }

    public function getOrdersByNumber(string $orderNumber, ?int $warehouseId = null): object
    {
        return $this->model->with(['user'])
            ->when($warehouseId, function ($query) use ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            })
            ->where('id', 'LIKE', '%'.$orderNumber.'%')
            ->whereIn('status', CombineOrderValidStatusesEnum::cases())
            ->where('is_paid_for_delivery', false)
            ->whereNull('combined_order_id')
            ->whereColumn('shipping_amount', 'shipping_owing_amount')
            ->get();
    }

    public function getUserNotCompletedOrdersCount(int $userId): int
    {
        return $this->model->whereNotIn('status', CompletedOrderStatusEnum::cases())
            ->where('user_id', $userId)
            ->get()
            ->count();
    }

    public function getOrdersForDeliveryAccount(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): LengthAwarePaginator {
        $perPage = $filters->getPerPage();
        $query = $this->getOrdersForDeliveryAccountQuery($filters, $deliveryId, $multipleOrderNumbers);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    private function getOrdersForDeliveryAccountQuery(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        ?int $deliveryId = null,
        ?array $multipleOrderNumbers = null,
    ) {
        $receiverSsidOrName = $filters->getReceiverNameOrSsid();
        $orderNumber = $filters->getOrderNumber();
        $currency = $filters->getCurrency();
        $startDate = $filters->getStartDate();
        $endDate = $filters->getEndDate();
        $orderStatus = $filters->getOrderStatus();
        $localCountryRegionId = $filters->getLocalRegionId();
        $isCombined = $filters->getIsCombined();
        $isSingle = $filters->getIsSingle();
        $deliverPaidBy = $filters->getDeliveryPaidBy();
        $paymentStatus = $filters->getPaymentStatus();

        return $this->model->newQuery()
            ->whereNotNull('delivery_id')
            ->with([
                'setting',
                'user',
                'statusChangeHistory' => function ($query) {
                    $query->where('status', '>=', OrderStatusEnum::SHIPPED->value)->orderBy('created_at');
                },
                'transactions' => function ($query) {
                    $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value);
                },
                'combinedOrder',
                'withdrawRequest',
            ])
            ->when($deliveryId, function ($query) use ($deliveryId) {
                $query->where('delivery_id', $deliveryId)
                    ->where('status', '!=', OrderStatusEnum::RETURN->value);
            })
            ->when($receiverSsidOrName, function ($query) use ($receiverSsidOrName) {
                $query->whereHas('user', function ($query) use ($receiverSsidOrName) {
                    $query->where('name', 'LIKE', '%'.$receiverSsidOrName.'%');
                    $query->orWhere('ssid', 'LIKE', '%'.$receiverSsidOrName.'%');
                });
            })
            ->when(!empty($multipleOrderNumbers), function ($query) use ($multipleOrderNumbers) {
                $query->whereIn('id', $multipleOrderNumbers);
            })
            ->when(empty($multipleOrderNumbers) && $orderNumber !== null, function ($query) use ($orderNumber) {
                $query->where('id', 'LIKE', '%'.$orderNumber.'%');
            })
            ->when($currency !== null, function ($query) use ($currency) {
                $query->whereHas('transactions', function ($query) use ($currency) {
                    $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value)
                        ->where('currency_type', $currency);
                });
            })
            ->when($startDate, function ($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->where('created_at', '<=', $endDate);
            })
            ->when($orderStatus, function ($query) use ($orderStatus) {
                $query->where('status', $orderStatus);
            })
            ->when($localCountryRegionId, function ($query) use ($localCountryRegionId) {
                $query->whereHas('setting', function ($query) use ($localCountryRegionId) {
                    $query->where('local_country_region_id', $localCountryRegionId);
                });
            })
            ->when($isCombined, function ($query) use ($isCombined) {
                $query->whereNotNull('combined_order_id');
            })
            ->when($isSingle, function ($query) use ($isSingle) {
                $query->whereNull('combined_order_id');
            })
            ->when($deliverPaidBy !== null, function ($query) use ($deliverPaidBy) {
                $query->where(function ($q) use ($deliverPaidBy) {
                    if ($deliverPaidBy) {
                        $q->where(function ($sub) {
                            $sub->where('shipping_owing_amount', '!=', 0)
                                ->where('orders.is_paid_for_delivery', true)
                                ->orWhereColumn('orders.shipping_amount', '!=', 'orders.shipping_owing_amount')
                                ->orWhereHas('combinedOrder', function ($q) {
                                    $q->where('is_paid_by_receiver_wallet', true)
                                        ->orWhere('is_paid_for_delivery', true);
                                });
                        });
                    } else {
                        $q->where(function ($sub) {
                            $sub->where('shipping_owing_amount', '!=', 0)
                                ->where('orders.is_paid_for_delivery', false)
                                ->whereColumn('orders.shipping_amount', '=', 'orders.shipping_owing_amount')
                                ->whereDoesntHave('combinedOrder', function ($q) {
                                    $q->where('is_paid_by_receiver_wallet', true)
                                        ->orWhere('is_paid_for_delivery', true);
                                });
                        });
                    }
                });
            })
            ->when($paymentStatus !== null, function ($query) use ($paymentStatus) {
                if ($paymentStatus) {
                    $query->where(function ($q) {
                        $q->where('order_owing_amount', 0)
                            ->orWhereHas('withdrawRequest', function ($subQuery) {
                                $subQuery->where('type', WithdrawRequestTypeEnum::FOR_ORDER->value)
                                    ->where('status', DeliveryRequestAcceptedStatusEnum::ACCEPTED->value);
                            });
                    });
                } else {
                    $query->where(function ($q) {
                        $q->where('order_owing_amount', '!=', 0)
                            ->where(function ($sub) {
                                $sub->whereDoesntHave('withdrawRequest')
                                    ->orWhereHas('withdrawRequest', function ($subQuery) {
                                        $subQuery->where('type', WithdrawRequestTypeEnum::FOR_ORDER->value)
                                            ->where('status', '!=', DeliveryRequestAcceptedStatusEnum::ACCEPTED->value);
                                    });
                            });
                    });
                }
            });

    }

    public function getDeliveryAccountOrdersForExport(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        ?int $deliveryId,
        array $multipleOrderNumbers
    ) {
        $query = $this->getOrdersForDeliveryAccountQuery($filters, $deliveryId, $multipleOrderNumbers);
        return $query->orderByDesc('created_at')->get();
    }

    public function getOrdersForDeliveryRequest(array $orderIds): object
    {
        return $this->model->whereIn('id', $orderIds)->get();
    }

    public function getDeliveryOrders(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters
    ): lengthAwarePaginator {
        $perPage = $filters->getPerPage();
        $deliveryId = $filters->getDeliveryId();

        $query = $this->getOrdersForDeliveryAccountQuery($filters, $deliveryId);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getDeliveryOrdersForChangeStatus(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        int $deliveryId,
    ): array {
        $query = $this->getOrdersForDeliveryAccountQuery($filters, $deliveryId);

        return $query->get()->pluck('id')->toArray();
    }

    public function getDeliveryOrderForExport(GetOrdersForDeliveryAccountRequestFormatterInterface $filters): object
    {
        $query = $this->getOrdersForDeliveryAccountQuery($filters);

        return $query->orderByDesc('created_at')->get();
    }

    public function getProductPricedCount(GetOrderListForAdminRequestFormatterInterface $filters): int
    {
        $productCode = $filters->getCode();

        $orderIds = $this->getOrdersForQuery($filters)->pluck('id');

        return (int) DB::table('order_product_color_logs as logs')
            ->join('product_colors as pc', 'logs.product_color_id', '=', 'pc.id')
            ->whereIn('logs.order_id', $orderIds)
            ->where('pc.code', $productCode)
            ->sum('logs.quantity');
    }

    public function setMainOrderForCombine(int $combinedOrderId, int $userId): ?int
    {
        return $this->model
            ->where('combined_order_id', $combinedOrderId)
            ->where('user_id', $userId)
            ->orderByDesc('order_owing_amount')
            ->first()?->id;
    }

    private function getPartnerOrdersForQuery(GetOrderListForPartnerRequestFormatterInterface $filters, int $userId)
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->with([
                'promotionOrder.promotionProduct',
                'setting',
                'transactions' => fn($query) =>
                $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value),
            ])
            ->when($filters->getOrderNumber() !== null, fn($query) =>
                $query->where('id', $filters->getOrderNumber())
            )
            ->when($filters->getWarehouseId() !== null, fn($query) =>
                $query->where('warehouse_id', $filters->getWarehouseId())
            )
            ->when($filters->getCurrency() !== null, fn($query) =>
                $this->applyCurrencyFilter($query, $filters->getCurrency())
            )
            ->when($filters->getStartDate() !== null, fn($query) =>
                $query->where('created_at', '>=', $filters->getStartDate())
            )
            ->when($filters->getEndDate() !== null, fn($query) =>
                $query->where('created_at', '<=', $filters->getEndDate())
            )
            ->when($filters->getStatus() !== null, fn($query) =>
                $query->where('status', $filters->getStatus())
            )
            ->when($filters->getAmountFrom() !== null, fn($query) =>
                $query->where('order_amount', '>=', $filters->getAmountFrom())
            )
            ->when($filters->getAmountTo() !== null, fn($query) =>
                $query->where('order_amount', '<=', $filters->getAmountTo())
            );
    }

    public static function applyCurrencyFilter(Builder $query, int $currency): void
    {
        match ($currency) {
            TransactionCurrencyTypeEnum::EXTERNAL->value =>
            $query->whereColumn('order_owing_amount', 'order_amount'),

            TransactionCurrencyTypeEnum::CU_EXTERNAL->value =>
            $query->where('order_owing_amount', '!=', 0)
                ->whereColumn('order_owing_amount', '!=', 'order_amount'),

            default =>
            $query->where('order_owing_amount', '=', 0)
                ->whereHas('transactions', function ($query) use ($currency) {
                    $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value)
                        ->where('currency_type', $currency);
                }),
        };
    }

    public function bulkUpdateField(array $orderIds, string $field, int $value): void
    {
        $this->model->whereIn('id', $orderIds)->update([
            $field => $value,
        ]);
    }

    public function updateCombinedOrderItems(array $orderIds, string $field, int $deliveryWithdrawRequestId): void
    {
        $combinedOrderIds = DB::table('orders')
            ->whereIn('id', $orderIds)
            ->whereNotNull('combined_order_id')
            ->distinct()
            ->pluck('combined_order_id');

        DB::table('orders')
            ->whereIn('id', $orderIds)
            ->orWhereIn('combined_order_id', $combinedOrderIds)
            ->update([$field => $deliveryWithdrawRequestId]);
    }

    public function getCountWhereFieldSet(array $orderIds, string $withdrawField, string $withdrawRelation): int
    {
        return $this->model->whereIn('id', $orderIds)
            ->whereNotNull($withdrawField)
            ->whereHas($withdrawRelation, function (Builder $query) {
                $query->where('status', WithdrawRequestStatusEnum::PAID->value);
            })
            ->count();
    }

    public function filterCombinedOrdersForChangeStatus(array $orderIds): array
    {
        return $this->model->whereIn('id', $orderIds)
            ->whereNotNull('combined_order_id')
            ->pluck('combined_order_id')
            ->unique()
            ->toArray();
    }

    public function filterSingleOrdersForChangeStatus(array $orderIds): object
    {
        return $this->model->whereIn('id', $orderIds)
            ->whereNull('combined_order_id')
            ->get();
    }
}
