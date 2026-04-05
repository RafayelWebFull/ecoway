<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetDeliveryWithdrawRequestRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetDeliveryWithdrawRequestRequestFormatter implements GetDeliveryWithdrawRequestRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $status;

    public ?int $periodId;

    public ?int $deliveryId;

    public int $type;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->status = isset($request['status']) ? (string) $request['status'] : null;
        $this->periodId = isset($request['period_id']) ? (int) $request['period_id'] : null;
        $this->deliveryId = isset($request['delivery_id']) ? (int) $request['delivery_id'] : null;
        $this->type = (int) $request['type'];
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getStartDate(): ?string
    {
        return $this->normalizeStartDate($this->startDate);
    }

    public function getEndDate(): ?string
    {
        return $this->normalizeEndDate($this->endDate);
    }

    public function getStatus(): ?int
    {
        return $this->status;
    }

    public function getPeriodId(): ?int
    {
        return $this->periodId;
    }

    public function getDeliveryId(): ?int
    {
        return $this->deliveryId;
    }

    public function getType(): int
    {
        return $this->type;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }
}
