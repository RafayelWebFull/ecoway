<?php

namespace App\Formatters\Interfaces;

interface FinanceOperationRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getOperationNumber(): ?int;

    public function getDescription(): ?string;

    public function getCurrencyType(): ?int;

    public function getSenderNameOrSsid(): ?string;

    public function getReceiverNameOrSsid(): ?string;

    public function getAmountFrom(): ?float;

    public function getAmountTo(): ?float;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
