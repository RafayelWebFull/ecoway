<?php

namespace App\Formatters;

use App\Formatters\Interfaces\FinanceOperationRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class FinanceOperationRequestFormatter implements FinanceOperationRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $operationNumber;

    protected ?string $description;

    protected ?int $currencyType;

    protected ?string $senderNameOrSsid;

    protected ?string $receiverNameOrSid;

    protected ?float $amountFrom;

    protected ?float $amountTo;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->operationNumber = isset($request['operation_number']) ? (int) $request['operation_number'] : null;
        $this->description = isset($request['description']) ? (string) $request['description'] : null;
        $this->currencyType = isset($request['currency_type']) ? (int) $request['currency_type'] : null;
        $this->senderNameOrSsid = isset($request['sender_name_or_ssid']) ?
            (string) $request['sender_name_or_ssid'] : null;
        $this->receiverNameOrSid = isset($request['receiver_name_or_ssid']) ?
            (string) $request['receiver_name_or_ssid'] : null;
        $this->amountFrom = isset($request['amount_from']) ? (float) $request['amount_from'] : null;
        $this->amountTo = isset($request['amount_to']) ? (float) $request['amount_to'] : null;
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

    public function getOperationNumber(): ?int
    {
        return $this->operationNumber;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCurrencyType(): ?int
    {
        return $this->currencyType;
    }

    public function getSenderNameOrSsid(): ?string
    {
        return $this->senderNameOrSsid;
    }

    public function getReceiverNameOrSsid(): ?string
    {
        return $this->receiverNameOrSid;
    }

    public function getAmountFrom(): ?float
    {
        return $this->amountFrom;
    }

    public function getAmountTo(): ?float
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
