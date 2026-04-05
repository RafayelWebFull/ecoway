<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetUserWalletByTypeRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getWalletType(): int;

    public function getAmountFrom(): ?float;

    public function getAmountTo(): ?float;

    public function getWithdrawalAmount(): ?float;

    public function getIsSelectAll(): ?bool;

    public function getWithdrawalIds(): array;

    public function getWithdrawalWithoutIds(): array;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
