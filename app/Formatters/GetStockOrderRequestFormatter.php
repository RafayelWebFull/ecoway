<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetStockOrderRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetStockOrderRequestFormatter implements GetStockOrderRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $status;

    public ?int $userId;

    protected ?string $code;

    protected ?string $orderNumber;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->userId = isset($request['user_id']) ? (int) $request['user_id'] : null;
        $this->code = isset($request['code']) ? (string) $request['code'] : null;
        $this->orderNumber = isset($request['order_number']) ? (string) $request['order_number'] : null;
        $this->status = isset($request['status']) ? (int) $request['status'] : null;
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

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getOrderNumber(): ?string
    {
        return $this->orderNumber;
    }

    public function getStatus(): ?int
    {
        return $this->status;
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
