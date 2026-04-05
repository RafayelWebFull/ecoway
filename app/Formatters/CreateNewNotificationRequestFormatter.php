<?php

namespace App\Formatters;

use App\Formatters\Interfaces\CreateNewNotificationRequestFormatterInterface;

final class CreateNewNotificationRequestFormatter implements CreateNewNotificationRequestFormatterInterface
{
    protected ?bool $isPriority;

    protected ?bool $isActive;

    protected ?bool $isInactive;

    protected array $notificationTexts;

    protected ?array $ranks;

    protected ?array $roles;

    protected ?array $regions;

    public function __invoke(array $request): self
    {
        $this->isPriority = isset($request['is_priority']) ? (bool) $request['is_priority'] : null;
        $this->isActive = isset($request['is_active']) ? (bool) $request['is_active'] : null;
        $this->isInactive = isset($request['is_inactive']) ? (bool) $request['is_inactive'] : null;
        $this->notificationTexts = (array) $request['translatable_info'];
        $this->ranks = isset($request['ranks']) ? (array) $request['ranks'] : [];
        $this->roles = isset($request['roles']) ? (array) $request['roles'] : [];
        $this->regions = isset($request['regions']) ? (array) $request['regions'] : [];

        return $this;
    }

    public function getIsPriority(): ?bool
    {
        return $this->isPriority;
    }

    public function getIsActive(): ?bool
    {
        return $this->isActive;
    }

    public function getIsInactive(): ?bool
    {
        return $this->isInactive;
    }

    public function getNotificationTexts(): array
    {
        return $this->notificationTexts;
    }

    public function getRanks(): ?array
    {
        return $this->ranks;
    }

    public function getRoles(): ?array
    {
        return $this->roles;
    }

    public function getRegions(): ?array
    {
        return $this->regions;
    }
}
