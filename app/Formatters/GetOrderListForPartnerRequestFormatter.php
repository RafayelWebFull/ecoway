<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetOrderListForPartnerRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetOrderListForPartnerRequestFormatter implements GetOrderListForPartnerRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $status;

    protected ?int $orderNumber;

    protected ?int $warehouseId;

    protected ?int $currency;

    protected ?int $amountFrom;

    protected ?int $amountTo;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->status = isset($request['status']) ? (int) $request['status'] : null;
        $this->orderNumber = isset($request['order_number']) ? (int) $request['order_number'] : null;
        $this->warehouseId = isset($request['warehouse_id']) ? (int) $request['warehouse_id'] : null;
        $this->currency = isset($request['currency']) ? (int) $request['currency'] : null;
        $this->amountTo = isset($request['amount_to']) ? (int) $request['amount_to'] : null;
        $this->amountFrom = isset($request['amount_from']) ? (int) $request['amount_from'] : null;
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

    public function getOrderNumber(): ?int
    {
        return $this->orderNumber;
    }

    public function getWarehouseId(): ?int
    {
        return $this->warehouseId;
    }

    public function getCurrency(): ?int
    {
        return $this->currency;
    }

    public function getAmountFrom(): ?int
    {
        return $this->amountFrom;
    }

    public function getAmountTo(): ?int
    {
        return $this->amountTo;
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
