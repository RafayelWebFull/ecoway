<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetTransactionRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getSenderSsidOrName(): ?string;

    public function getReceiverSsidOrName(): ?string;

    public function getAmountFrom(): ?float;

    public function getAmountTo(): ?float;

    public function getWalletType(): ?int;

    public function getReason(): ?int;

    public function getAction(): ?int;

    public function getCurrencyType(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
