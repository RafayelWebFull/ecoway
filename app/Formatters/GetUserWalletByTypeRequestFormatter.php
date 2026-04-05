<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetUserWalletByTypeRequestFormatterInterface;

final class GetUserWalletByTypeRequestFormatter implements GetUserWalletByTypeRequestFormatterInterface
{
    protected int $walletType;

    protected ?float $amountFrom;

    protected ?float $amountTo;

    protected ?float $withdrawalAmount;

    protected ?bool $isSelectAll;

    protected array $withdrawalIds;

    protected array $withdrawalWithoutIds;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->walletType = (int) $request['wallet_type'];
        $this->amountFrom = isset($request['amount_from']) ? (float) $request['amount_from'] : null;
        $this->amountTo = isset($request['amount_to']) ? (float) $request['amount_to'] : null;
        $this->withdrawalAmount = isset($request['withdrawal_amount']) ? (float) $request['withdrawal_amount'] : null;
        $this->isSelectAll = isset($request['is_select_all']) ? (bool) $request['is_select_all'] : null;
        $this->withdrawalIds = isset($request['withdrawal_ids']) ? (array) $request['withdrawal_ids'] : [];
        $this->withdrawalWithoutIds = isset($request['withdrawal_without_ids']) ? (array) $request['withdrawal_without_ids'] : [];
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getWalletType(): int
    {
        return $this->walletType;
    }

    public function getAmountFrom(): ?float
    {
        return $this->amountFrom;
    }

    public function getAmountTo(): ?float
    {
        return $this->amountTo;
    }

    public function getWithdrawalAmount(): ?float
    {
        return $this->withdrawalAmount;
    }

    public function getIsSelectAll(): ?bool
    {
        return $this->isSelectAll;
    }

    public function getWithdrawalIds(): array
    {
        return $this->withdrawalIds;
    }

    public function getWithdrawalWithoutIds(): array
    {
        return $this->withdrawalWithoutIds;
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
