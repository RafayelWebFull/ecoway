<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetCombinedOrderRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetCombinedOrderRequestFormatter implements GetCombinedOrderRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $orderNumber;

    protected ?int $combinedOrderNumber;

    protected ?string $ssidOrName;

    protected ?int $status;

    protected ?int $localCountryId;

    protected ?int $localCountryRegionId;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->orderNumber = isset($request['order_number']) ? (int) $request['order_number'] : null;
        $this->combinedOrderNumber = isset($request['combined_order_number']) ?
            (int) $request['combined_order_number'] : null;
        $this->ssidOrName = isset($request['ssid_or_name']) ? (string) $request['ssid_or_name'] : null;
        $this->status = isset($request['status']) ? (int) $request['status'] : null;
        $this->localCountryId = isset($request['local_country_id']) ? (int) $request['local_country_id'] : null;
        $this->localCountryRegionId = isset($request['local_country_region_id']) ? (int) $request['local_country_region_id'] : null;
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

    public function getOrderNumber(): ?int
    {
        return $this->orderNumber;
    }

    public function getCombinedOrderNumber(): ?int
    {
        return $this->combinedOrderNumber;
    }

    public function getSsidOrName(): ?string
    {
        return $this->ssidOrName;
    }

    public function getStatus(): ?int
    {
        return $this->status;
    }

    public function getLocalCountryId(): ?int
    {
        return $this->localCountryId;
    }

    public function getLocalCountryRegionId(): ?int
    {
        return $this->localCountryRegionId;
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
