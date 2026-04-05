<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;

final class GetUserWithChildrenRequestFormatter implements GetUserWithChildrenRequestFormatterInterface
{
    protected ?int $periodId;

    protected ?int $ssid;

    protected ?string $name;
    protected ?int $parentSsid;

    protected ?string $phoneNumber;

    protected ?int $pvFrom;

    protected ?int $pvTo;

    protected ?int $pgvFrom;

    protected ?int $pgvTo;

    protected ?int $tgvFrom;

    protected ?int $tgvTo;

    protected ?int $rankId;

    protected ?int $activity;

    protected ?bool $isNew;

    public function __invoke(array $request): self
    {
        $this->periodId = isset($request['period_id']) ? (int) $request['period_id'] : null;
        $this->ssid = isset($request['ssid']) ? (int) $request['ssid'] : null;
        $this->name = isset($request['name']) ? (string) $request['name'] : null;
        $this->parentSsid = isset($request['parent_ssid']) ? (int) $request['parent_ssid'] : null;
        $this->phoneNumber = isset($request['phone_number']) ? (string) $request['phone_number'] : null;
        $this->pvFrom = isset($request['pv_from']) ? (int) $request['pv_from'] : null;
        $this->pvTo = isset($request['pv_to']) ? (int) $request['pv_to'] : null;
        $this->pgvFrom = isset($request['pgv_from']) ? (int) $request['pgv_from'] : null;
        $this->pgvTo = isset($request['pgv_to']) ? (int) $request['pgv_to'] : null;
        $this->tgvFrom = isset($request['tgv_from']) ? (int) $request['tgv_from'] : null;
        $this->tgvTo = isset($request['tgv_to']) ? (int) $request['tgv_to'] : null;
        $this->rankId = isset($request['rank_id']) ? (int) $request['rank_id'] : null;
        $this->activity = isset($request['activity']) ? (int) $request['activity'] : null;
        $this->isNew = isset($request['is_new']) ? (int) $request['is_new'] : null;

        return $this;
    }

    public function getPeriodId(): ?int
    {
        return $this->periodId;
    }
    public function getSsid(): ?int
    {
        return $this->ssid;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getParentSsid(): ?int
    {
        return $this->parentSsid;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function getPvFrom(): ?int
    {
        return $this->pvFrom;
    }

    public function getPvTo(): ?int
    {
        return $this->pvTo;
    }

    public function getPgvFrom(): ?int
    {
        return $this->pgvFrom;
    }

    public function getPgvTo(): ?int
    {
        return $this->pgvTo;
    }

    public function getTgvFrom(): ?int
    {
        return $this->tgvFrom;
    }

    public function getTgvTo(): ?int
    {
        return $this->tgvTo;
    }

    public function getRankId(): ?int
    {
        return $this->rankId;
    }

    public function getActivity(): ?int
    {
        return $this->activity;
    }

    public function isNew(): ?bool
    {
        return $this->isNew;
    }
}
