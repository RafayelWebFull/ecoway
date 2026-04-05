<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetOrderListForAdminRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;
use Carbon\Carbon;

final class GetOrderListForAdminRequestFormatter implements GetOrderListForAdminRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $ssidOrName;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $status;

    protected ?int $orderNumber;

    protected ?int $stockForBranch;

    protected ?string $code;

    public ?int $warehouseId;

    protected ?int $currency;

    protected ?bool $notifyMe;

    protected ?bool $isPriority;

    protected ?bool $combined;

    protected ?bool $single;

    protected ?bool $isValidForCombine;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->ssidOrName = isset($request['ssid_or_name']) ? (string) $request['ssid_or_name'] : null;
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->status = isset($request['status']) ? (int) $request['status'] : null;
        $this->orderNumber = isset($request['order_number']) ? (int) $request['order_number'] : null;
        $this->stockForBranch = isset($request['stock_for_branch']) ? (int) $request['stock_for_branch'] : null;
        $this->code = isset($request['code']) ? (string) $request['code'] : null;
        $this->warehouseId = isset($request['warehouse_id']) ? (int) $request['warehouse_id'] : null;
        $this->currency = isset($request['currency']) ? (int) $request['currency'] : null;
        $this->notifyMe = isset($request['notify_me']) ? (bool) $request['notify_me'] : null;
        $this->isPriority = isset($request['is_priority']) ? (bool) $request['is_priority'] : null;
        $this->isValidForCombine = isset($request['is_valid_for_combine']) ? (bool) $request['is_valid_for_combine'] : null;
        $this->combined = isset($request['combined']) ? (bool) $request['combined'] : null;
        $this->single = isset($request['single']) ? (bool) $request['single'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getSsidOrName(): ?string
    {
        return $this->ssidOrName;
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

    public function getStockForBranch(): ?int
    {
        return $this->stockForBranch;
    }

    public function getOrderNumber(): ?int
    {
        return $this->orderNumber;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getWarehouseId(): ?int
    {
        return $this->warehouseId;
    }

    public function getCurrency(): ?int
    {
        return $this->currency;
    }

    public function getNotifyMe(): ?bool
    {
        return $this->notifyMe;
    }

    public function getIsPriority(): ?bool
    {
        return $this->isPriority;
    }

    public function getCombined(): ?bool
    {
        return $this->combined;
    }

    public function getSingle(): ?bool
    {
        return $this->single;
    }

    public function getIsValidForCombine(): ?bool
    {
        return $this->isValidForCombine;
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
