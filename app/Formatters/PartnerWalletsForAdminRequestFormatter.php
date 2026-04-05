<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\PartnerWalletsForAdminRequestFormatterInterface;

final class PartnerWalletsForAdminRequestFormatter implements PartnerWalletsForAdminRequestFormatterInterface
{
    protected ?string $searchPartnerNameOrSsid;

    protected ?string $searchMentorNameOrSsid;

    protected ?float $amountFrom;

    protected ?float $amountTo;

    protected ?bool $rankMoreThanZero;

    protected ?bool $roleMoreThanZero;

    protected ?bool $isPriority;

    protected ?bool $isActive;

    protected ?bool $isBlocked;

    protected ?bool $isWalletBlocked;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->searchPartnerNameOrSsid = isset($request['search_partner_name_or_ssid']) ?
            (string) $request['search_partner_name_or_ssid'] : null;
        $this->searchMentorNameOrSsid = isset($request['search_mentor_name_or_ssid']) ?
            (string) $request['search_mentor_name_or_ssid'] : null;
        $this->amountFrom = isset($request['amount_from']) ? (float) $request['amount_from'] : null;
        $this->amountTo = isset($request['amount_to']) ? (float) $request['amount_to'] : null;
        $this->rankMoreThanZero = isset($request['rank_more_than_zero']) ?
            (bool) $request['rank_more_than_zero'] : null;
        $this->roleMoreThanZero = isset($request['role_more_than_zero']) ?
            (bool) $request['role_more_than_zero'] : null;
        $this->isPriority = isset($request['is_priority']) ? (bool) $request['is_priority'] : null;
        $this->isActive = isset($request['is_active']) ? (bool) $request['is_active'] : null;
        $this->isBlocked = isset($request['is_blocked']) ? (bool) $request['is_blocked'] : null;
        $this->isWalletBlocked = isset($request['is_wallet_blocked']) ? (bool) $request['is_wallet_blocked'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;

        return $this;
    }

    public function getPartnerNameOrSsid(): ?string
    {
        return $this->searchPartnerNameOrSsid;
    }

    public function getMentorNameOrSsid(): ?string
    {
        return $this->searchMentorNameOrSsid;
    }

    public function getAmountFrom(): ?float
    {
        return $this->amountFrom;
    }

    public function getAmountTo(): ?float
    {
        return $this->amountTo;
    }

    public function getRankMoreThanZero(): ?bool
    {
        return $this->rankMoreThanZero;
    }

    public function getRoleMoreThanZero(): ?bool
    {
        return $this->roleMoreThanZero;
    }

    public function getIsPriority(): ?bool
    {
        return $this->isPriority;
    }

    public function getIsActive(): ?bool
    {
        return $this->isActive;
    }

    public function getIsBlocked(): ?bool
    {
        return $this->isBlocked;
    }

    public function getIsWalletBlocked(): ?bool
    {
        return $this->isWalletBlocked;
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
