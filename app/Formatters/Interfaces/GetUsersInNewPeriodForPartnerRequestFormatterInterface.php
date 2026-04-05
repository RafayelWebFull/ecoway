<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetUsersInNewPeriodForPartnerRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLevel(): ?int;

    public function getActivity(): ?int;

    public function getSource(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;

}
