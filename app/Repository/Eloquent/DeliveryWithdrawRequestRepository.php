<?php

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\GetDeliveryWithdrawRequestRequestFormatterInterface;
use App\Models\DeliveryWithdrawRequest;
use App\Repository\DeliveryWithdrawRequestRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class DeliveryWithdrawRequestRepository extends BaseRepository implements DeliveryWithdrawRequestRepositoryInterface
{
    public function __construct(
        DeliveryWithdrawRequest $model
    ) {
        parent::__construct($model);
    }

    public function getDeliveryWithdrawRequests(
        GetDeliveryWithdrawRequestRequestFormatterInterface $filters,
        string $withField,
    ): LengthAwarePaginator {
        $perPage = $filters->getPerPage();
        $query = $this->getDeliveryWithdrawRequestsQuery($filters, $withField);

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    private function getDeliveryWithdrawRequestsQuery(
        GetDeliveryWithdrawRequestRequestFormatterInterface $filters,
        string $withField,
    ) {
        $startDate = $filters->getStartDate();
        $endDate = $filters->getEndDate();
        $periodId = $filters->getPeriodId();
        $deliveryId = $filters->getDeliveryId();
        $status = $filters->getStatus();
        $type = $filters->getType();

        return $this->model->newQuery()
            ->where('type', $type)
            ->with([$withField])
            ->when($startDate, function ($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->where('created_at', '<=', $endDate);
            })
            ->when($periodId, function ($query) use ($periodId) {
                $query->where('period_id', $periodId);
            })
            ->when($deliveryId, function ($query) use ($deliveryId) {
                $query->where('delivery_id', $deliveryId);
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            });
    }

    public function deliveryWithdrawRequestForExport(
        GetDeliveryWithdrawRequestRequestFormatterInterface $filters,
        string $withField,
    ): object {
        $query = $this->getDeliveryWithdrawRequestsQuery($filters, $withField);

        return $query->orderByDesc('created_at')->get();
    }

    public function getActiveDeliveryRequests(?int $deliveryId, int $receiver, int $type): object
    {
        return $this->model
            ->when($deliveryId, function ($query) use ($deliveryId) {
                $query->where('delivery_id', $deliveryId);
            })
            ->where('receiver_type', $receiver)
            ->where('type', $type)
            ->where('is_read', '!=', true)
            ->latest()
            ->get();
    }
}
