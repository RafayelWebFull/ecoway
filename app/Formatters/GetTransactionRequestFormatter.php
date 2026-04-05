<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetTransactionRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetTransactionRequestFormatter implements GetTransactionRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?string $senderSsidOrName;

    protected ?string $receiverSsidOrName;

    protected ?float $amountFrom;

    protected ?float $amountTo;

    protected ?int $walletType;

    protected ?int $reason;

    protected ?int $action;

    protected ?int $currencyType;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->senderSsidOrName = isset($request['sender_ssid_or_name']) ?
            (string) $request['sender_ssid_or_name'] : null;
        $this->receiverSsidOrName = isset($request['receiver_ssid_or_name']) ?
            (string) $request['receiver_ssid_or_name'] : null;
        $this->amountFrom = isset($request['amount_from']) ? (float) $request['amount_from'] : null;
        $this->amountTo = isset($request['amount_to']) ? (float) $request['amount_to'] : null;
        $this->walletType = isset($request['wallet_type']) ? (int) $request['wallet_type'] : null;
        $this->reason = isset($request['reason']) ? (int) $request['reason'] : null;
        $this->action = isset($request['action']) ? (int) $request['action'] : null;
        $this->currencyType = isset($request['currency_type']) ? (int) $request['currency_type'] : null;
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

    public function getSenderSsidOrName(): ?string
    {
        return $this->senderSsidOrName;
    }

    public function getReceiverSsidOrName(): ?string
    {
        return $this->receiverSsidOrName;
    }

    public function getAmountFrom(): ?float
    {
        return $this->amountFrom;
    }

    public function getAmountTo(): ?float
    {
        return $this->amountTo;
    }

    public function getWalletType(): ?int
    {
        return $this->walletType;
    }

    public function getReason(): ?int
    {
        return $this->reason;
    }

    public function getAction(): ?int
    {
        return $this->action;
    }

    public function getCurrencyType(): ?int
    {
        return $this->currencyType;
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
