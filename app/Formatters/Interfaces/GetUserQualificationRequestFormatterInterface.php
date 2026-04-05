<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetUserQualificationRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPvFrom(): ?int;

    public function getPvTo(): ?int;

    public function getPgvFrom(): ?int;

    public function getPgvTo(): ?int;

    public function getTgvFrom(): ?int;

    public function getTgvTo(): ?int;

    public function getActivity(): ?int;

    public function getWalletType(): ?int;

    public function getAmount(): ?float;

    public function getIsSelectAll(): ?bool;

    public function getReceiverIds(): array;

    public function getReceiverWithoutIds(): array;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
