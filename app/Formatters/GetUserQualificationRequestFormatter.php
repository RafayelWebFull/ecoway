<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetUserQualificationRequestFormatterInterface;

final class GetUserQualificationRequestFormatter implements GetUserQualificationRequestFormatterInterface
{
    protected ?int $pvFrom;

    protected ?int $pvTo;

    protected ?int $pgvFrom;

    protected ?int $pgvTo;

    protected ?int $tgvFrom;

    protected ?int $tgvTo;

    protected ?int $activity;

    protected ?int $walletType;

    protected ?float $amount;

    protected ?bool $isSelectAll;

    protected array $receiverIds;

    protected array $receiverWithoutIds;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->pvFrom = isset($request['pv_from']) ? (int) $request['pv_from'] : null;
        $this->pvTo = isset($request['pv_to']) ? (int) $request['pv_to'] : null;
        $this->pgvFrom = isset($request['pgv_from']) ? (int) $request['pgv_from'] : null;
        $this->pgvTo = isset($request['pgv_to']) ? (int) $request['pgv_to'] : null;
        $this->tgvFrom = isset($request['tgv_from']) ? (int) $request['tgv_from'] : null;
        $this->tgvTo = isset($request['tgv_to']) ? (int) $request['tgv_to'] : null;
        $this->activity = isset($request['activity']) ? (int) $request['activity'] : null;
        $this->walletType = isset($request['wallet_type']) ? (int) $request['wallet_type'] : null;
        $this->amount = isset($request['amount']) ? (float) $request['amount'] : null;
        $this->isSelectAll = isset($request['is_select_all']) ? (bool) $request['is_select_all'] : null;
        $this->receiverIds = isset($request['receiver_ids']) ? (array) $request['receiver_ids'] : [];
        $this->receiverWithoutIds = isset($request['receiver_without_ids'])
            ? (array) $request['receiver_without_ids'] : [];
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getPvFrom(): ?int
    {
        return $this->pvFrom;
    }

    public function getPvTo(): ?int
    {
        return $this->pvTo;
    }

    public function getPgvFrom(): ?int
    {
        return $this->pgvFrom;
    }

    public function getPgvTo(): ?int
    {
        return $this->pgvTo;
    }

    public function getTgvFrom(): ?int
    {
        return $this->tgvFrom;
    }

    public function getTgvTo(): ?int
    {
        return $this->tgvTo;
    }

    public function getActivity(): ?int
    {
        return $this->activity;
    }

    public function getWalletType(): ?int
    {
        return $this->walletType;
    }

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function getIsSelectAll(): ?bool
    {
        return $this->isSelectAll;
    }

    public function getReceiverIds(): array
    {
        return $this->receiverIds;
    }

    public function getReceiverWithoutIds(): array
    {
        return $this->receiverWithoutIds;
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
