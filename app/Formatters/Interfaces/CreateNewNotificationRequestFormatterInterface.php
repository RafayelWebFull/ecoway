<?php

namespace App\Formatters\Interfaces;

interface CreateNewNotificationRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getIsPriority(): ?bool;

    public function getIsActive(): ?bool;

    public function getIsInactive(): ?bool;

    public function getNotificationTexts(): array;

    public function getRanks(): ?array;

    public function getRoles(): ?array;

    public function getRegions(): ?array;
}
