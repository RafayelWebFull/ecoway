<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Formatters\Interfaces\GetActivityRequestFormatterInterface;
use App\Models\AccountActivity;
use App\Repository\AccountActivityRepositoryInterface;

final class AccountActivityRepository extends BaseRepository implements AccountActivityRepositoryInterface
{
    private const ORDER_RELATED_TYPES = [
        AccountActivityTrackingTypeEnum::PAYMENT_FOR_ORDER,
        AccountActivityTrackingTypeEnum::PAYMENT_FOR_SHIPPING,
        AccountActivityTrackingTypeEnum::CANCELED_ORDER,
        AccountActivityTrackingTypeEnum::CHANGED_ORDER_STATUS,
        AccountActivityTrackingTypeEnum::UPDATED_ORDER,
        AccountActivityTrackingTypeEnum::COMBINED_ORDER,
        AccountActivityTrackingTypeEnum::UPDATED_COMBINED_ORDER,
        AccountActivityTrackingTypeEnum::ADD_MORE_INFORMATION_FOR_ORDER,
        AccountActivityTrackingTypeEnum::CHANGE_COMBINED_ORDER_STATUS,
        AccountActivityTrackingTypeEnum::REMOVE_ORDER_FORM_COMBINED_ORDER,
        AccountActivityTrackingTypeEnum::UPDATE_PRODUCT_COUNT_IN_ORDER,
        AccountActivityTrackingTypeEnum::DELETE_PRODUCT_FROM_ORDER,
        AccountActivityTrackingTypeEnum::UPDATE_ORDER_ADDRESS,
        AccountActivityTrackingTypeEnum::CONFIRMED_ORDER,
        AccountActivityTrackingTypeEnum::UPDATE_ORDER_REGION,
        AccountActivityTrackingTypeEnum::PAYED_FOR_DELIVERY,
        AccountActivityTrackingTypeEnum::PAYED_FOR_DELIVERY_FOR_SINGLE,
        AccountActivityTrackingTypeEnum::ADD_PRODUCT_IN_ORDER,
    ];

    public function __construct(
        AccountActivity $model
    ) {
        parent::__construct($model);
    }

    public function getActivities(GetActivityRequestFormatterInterface $formatedFilters, ?array $roleIds = []): object
    {
        $userId = $formatedFilters->getUserId();
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();
        $ssidOrName = $formatedFilters->getPartnerNameOrSsid();
        $roleId = $formatedFilters->getRoleId();
        $orderId = $formatedFilters->getOrderId();
        $perPage = $formatedFilters->getPerPage();

        $query = $this->model->with('user')->newQuery();

        $query
            ->when($userId, function ($query) use ($userId) {
                $query->where('user_id', $userId)->orWhere('carrier_id', $userId);
            })
            ->when(count($roleIds), function ($query) use ($roleIds) {
                $query->whereHas('user.roles', function ($query) use ($roleIds) {
                    $query->whereIn('id', $roleIds);
                });
            })
            ->when($ssidOrName, function ($query) use ($ssidOrName) {
                $query->whereHas('user', function ($query) use ($ssidOrName) {
                    $query->where(function ($query) use ($ssidOrName) {
                        $query->where('name', 'like', '%'.$ssidOrName.'%')
                            ->orWhere('ssid', 'like', '%'.$ssidOrName.'%');
                    });
                });
            })
            ->when($startDate, function ($query) use ($startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            })
            ->when($roleId, function ($query) use ($roleId) {
                $query->whereHas('user.roles', function ($query) use ($roleId) {
                    $query->where('id', $roleId);
                });
            })
            ->when($orderId, function ($query) use ($orderId) {
                $query
                    ->whereIn('type', array_map(fn($e) => $e->value, self::ORDER_RELATED_TYPES))
                    ->where('text', 'LIKE', "%$orderId%");
            });

        return $query->orderByDesc('created_at')->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getActivitiesForOrder(int $orderId): object
    {
        return $this->model
            ->with('user')
            ->whereIn('type', array_map(fn($e) => $e->value, self::ORDER_RELATED_TYPES))
            ->where('text', 'LIKE', "%$orderId%")
            ->orderByDesc('created_at')
            ->get();
    }
}
