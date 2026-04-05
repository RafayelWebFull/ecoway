<?php

namespace App\Repository\Eloquent;

use App\Enums\DeliveryRequestAcceptedStatusEnum;
use App\Enums\OrderPaymentForType;
use App\Enums\WalletTypeEnum;
use App\Enums\WithdrawRequestTypeEnum;
use App\Formatters\Interfaces\GetCombinedOrderRequestFormatterInterface;
use App\Formatters\Interfaces\GetCombinedOrdersForDeliveryAccountRequestFormatterInterface;
use App\Models\CombinedOrder;
use App\Repository\CombinedOrderRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class CombinedOrderRepository extends BaseRepository implements CombinedOrderRepositoryInterface
{
    public function __construct(
        CombinedOrder $model
    ) {
        parent::__construct($model);
    }

    private function getCombinedOrdersQuery(
        GetCombinedOrderRequestFormatterInterface $formatedFilters,
        ?int $branchId = null
    ) {
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();
        $orderNumber = $formatedFilters->getOrderNumber();
        $combinedOrderNumber = $formatedFilters->getCombinedOrderNumber();
        $ssidOrName = $formatedFilters->getSsidOrName();
        $status = $formatedFilters->getStatus();
        $localCountryId = $formatedFilters->getLocalCountryId();
        $localCountryRegionId = $formatedFilters->getLocalCountryRegionId();

        $query = $this->model->with([
            'orders.transactions' => function ($transactionQuery) {
                $transactionQuery->selectRaw('order_id,
                                          SUM(CASE WHEN wallet_type = ? THEN amount ELSE 0 END) as total_cu_amount,
                                          SUM(CASE WHEN wallet_type = ? THEN amount ELSE 0 END) as total_gft_amount',
                    [WalletTypeEnum::GENERAL->value, WalletTypeEnum::BONUS->value])
                    ->where('order_payment_for_type', OrderPaymentForType::ORDER->value)
                    ->groupBy('order_id');
            },
            'user',
            'localCountry',
            'localRegion',
        ])->newQuery();

        $query->when($branchId, function ($query, $branchId) {
            return $query->whereHas('orders', function ($query) use ($branchId) {
                $query->where('warehouse_id', $branchId);
            });
        });

        $query->when($startDate, function ($query) use ($startDate) {
            return $query->whereDate('created_at', '>=', $startDate);
        });

        $query->when($endDate, function ($query) use ($endDate) {
            return $query->whereDate('created_at', '<=', $endDate);
        });

        $query->when($orderNumber, function ($query) use ($orderNumber) {
            return $query->whereHas('orders', function ($query) use ($orderNumber) {
                return $query->where('id', 'like', '%'.$orderNumber.'%');
            });
        });

        $query->when($combinedOrderNumber, function ($query) use ($combinedOrderNumber) {
            return $query->where('id', 'like', '%'.$combinedOrderNumber.'%');
        });

        $query->when($ssidOrName, function ($query) use ($ssidOrName) {
            return $query->whereHas('user', function ($query) use ($ssidOrName) {
                return $query->where('name', 'like', '%'.$ssidOrName.'%')
                    ->orWhere('ssid', 'like', '%'.$ssidOrName.'%');
            });
        });

        $query->when($status, function ($query) use ($status) {
            return $query->where('status', $status);
        });

        $query->when($localCountryId, function ($query) use ($localCountryId) {
            return $query->where('local_country_id', $localCountryId);
        });

        $query->when($localCountryRegionId, function ($query) use ($localCountryRegionId) {
            return $query->where('local_country_region_id', $localCountryRegionId);
        });

        $query->orderByDesc('created_at');

        return $query;
    }

    public function getCombinedOrders(
        GetCombinedOrderRequestFormatterInterface $formatedFilters,
        ?int $branchId = null,
    ): LengthAwarePaginator {
        $perPage = $formatedFilters->getPerPage();
        $query = $this->getCombinedOrdersQuery($formatedFilters, $branchId);

        return $query->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getCombinedOrderByFilterExport(GetCombinedOrderRequestFormatterInterface $formatedFilters)
    {
        $query = $this->getCombinedOrdersQuery($formatedFilters);

        return $query->orderByDesc('created_at')->get();
    }

    public function getSingleCombinedOrder(int $combinedOrderId): object
    {
        return $this->model->where('id', $combinedOrderId)->with(['user', 'orders'])->first();
    }

    public function getSelectedOrdersForChangeStatus(
        GetCombinedOrderRequestFormatterInterface $formatedFilters,
        ?int $branchId = null,
    ): array {
        $query = $this->getCombinedOrdersQuery($formatedFilters, $branchId);

        return $query->get()->pluck('id')->toArray();
    }

    public function getCombinedOrdersWithSingle(array $combinedOrderIds): object
    {
        return $this->model->with(['orders'])->whereIn('id', $combinedOrderIds)->get();
    }

    public function getCombinedOrdersForDeliveryAccount(
        GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $formatedFilters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): object {
        $perPage = $formatedFilters->getPerPage();
        $query = $this->getCombinedOrdersForDeliveryAccountQuery($formatedFilters, $deliveryId, $multipleOrderNumbers);

        return $query->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getDeliveryAccountCombinedOrdersForExport(
        GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $formatedFilters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): object {
        $query = $this->getCombinedOrdersForDeliveryAccountQuery($formatedFilters, $deliveryId, $multipleOrderNumbers);

        return $query->orderByDesc('created_at')->get();
    }

    private function getCombinedOrdersForDeliveryAccountQuery(
        GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $filters,
        int $deliveryId,
        array $multipleOrderNumbers,
    ): object {
        $ssidOrName = $filters->getReceiverNameOrSsid();
        $orderNumber = $filters->getOrderNumber();
        $currency = $filters->getCurrency();
        $startDate = $filters->getStartDate();
        $endDate = $filters->getEndDate();
        $status = $filters->getOrderStatus();
        $localCountryRegionId = $filters->getLocalRegionId();
        $deliverPaidBy = $filters->getDeliveryPaidBy();
        $paymentStatus = $filters->getPaymentStatus();

        $query = $this->model
            ->when($multipleOrderNumbers, function ($query) use ($multipleOrderNumbers) {
                return $query->whereIn('id', $multipleOrderNumbers);
            })
            ->with([
            'orders.transactions' => function ($transactionQuery) {
                $transactionQuery->selectRaw('order_id,
                                          SUM(CASE WHEN wallet_type = ? THEN amount ELSE 0 END) as total_cu_amount,
                                          SUM(CASE WHEN wallet_type = ? THEN amount ELSE 0 END) as total_gft_amount',
                    [WalletTypeEnum::GENERAL->value, WalletTypeEnum::BONUS->value])
                    ->where('order_payment_for_type', OrderPaymentForType::ORDER->value)
                    ->groupBy('order_id');
            },
            'user',
            'localCountry',
            'localRegion',
            'mainOrder',
            'mainOrder.payDeliveryFeeRequest',
        ])
            ->whereHas('orders', function ($query) use ($deliveryId, $multipleOrderNumbers) {
                $query->where('delivery_id', $deliveryId);
            })
            ->whereHas('mainOrder', function ($query) use ($currency, $deliverPaidBy, $paymentStatus) {
                $query->when($currency !== null, function ($query) use ($currency) {
                    $query->whereHas('transactions', function ($query) use ($currency) {
                        $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value)
                            ->where('currency_type', $currency);
                    });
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
            })
            ->newQuery();

        $query->when($startDate, function ($query) use ($startDate) {
            return $query->whereDate('created_at', '>=', $startDate);
        });

        $query->when($endDate, function ($query) use ($endDate) {
            return $query->whereDate('created_at', '<=', $endDate);
        });

        $query->when($orderNumber, function ($query) use ($orderNumber) {
            return $query->whereHas('orders', function ($query) use ($orderNumber) {
                return $query->where('id', 'like', '%'.$orderNumber.'%');
            });
        });

        $query->when($ssidOrName, function ($query) use ($ssidOrName) {
            return $query->whereHas('user', function ($query) use ($ssidOrName) {
                return $query->where('name', 'like', '%'.$ssidOrName.'%')
                    ->orWhere('ssid', 'like', '%'.$ssidOrName.'%');
            });
        });

        $query->when($status, function ($query) use ($status) {
            return $query->where('status', $status);
        });

        $query->when($localCountryRegionId, function ($query) use ($localCountryRegionId) {
            return $query->where('local_country_region_id', $localCountryRegionId);
        });

        return $query;
    }
}
