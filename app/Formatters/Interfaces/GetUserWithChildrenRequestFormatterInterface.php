<?php

namespace App\Formatters\Interfaces;

interface GetUserWithChildrenRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPeriodId(): ?int;

    public function getSsid(): ?int;

    public function getName(): ?string;

    public function getParentSsid(): ?int;

    public function getPhoneNumber(): ?string;

    public function getPvFrom(): ?int;

    public function getPvTo(): ?int;

    public function getPgvFrom(): ?int;

    public function getPgvTo(): ?int;

    public function getTgvFrom(): ?int;

    public function getTgvTo(): ?int;

    public function getRankId(): ?int;

    public function getActivity(): ?int;

    public function isNew(): ?bool;
}
