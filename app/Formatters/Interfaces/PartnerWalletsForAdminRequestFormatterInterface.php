<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface PartnerWalletsForAdminRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPartnerNameOrSsid(): ?string;

    public function getMentorNameOrSsid(): ?string;

    public function getAmountFrom(): ?float;

    public function getAmountTo(): ?float;

    public function getRankMoreThanZero(): ?bool;

    public function getRoleMoreThanZero(): ?bool;

    public function getIsPriority(): ?bool;

    public function getIsActive(): ?bool;

    public function getIsBlocked(): ?bool;

    public function getIsWalletBlocked(): ?bool;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
