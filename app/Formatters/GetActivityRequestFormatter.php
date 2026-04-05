<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetActivityRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetActivityRequestFormatter implements GetActivityRequestFormatterInterface
{
    use DateRangeSanitizer;

    public ?int $userId;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?string $searchPartnerNameOrSsid;

    protected ?int $roleId;

    protected ?int $orderId;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->userId = isset($request['user_id']) ? (int) $request['user_id'] : null;
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->searchPartnerNameOrSsid = isset($request['search_partner_name_or_ssid']) ?
            (string) $request['search_partner_name_or_ssid'] : null;
        $this->roleId = isset($request['role_id']) ? (int) $request['role_id'] : null;
        $this->orderId = isset($request['order_id']) ? (int) $request['order_id'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getStartDate(): ?string
    {
        return $this->normalizeStartDate($this->startDate);
    }

    public function getEndDate(): ?string
    {
        return $this->normalizeEndDate($this->endDate);
    }

    public function getPartnerNameOrSsid(): ?string
    {
        return $this->searchPartnerNameOrSsid;
    }

    public function getRoleId(): ?int
    {
        return $this->roleId;
    }

    public function getOrderId(): ?int
    {
        return $this->orderId;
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
