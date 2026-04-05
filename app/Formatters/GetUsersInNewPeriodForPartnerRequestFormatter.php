<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetUsersInNewPeriodForPartnerRequestFormatterInterface;

final class GetUsersInNewPeriodForPartnerRequestFormatter implements GetUsersInNewPeriodForPartnerRequestFormatterInterface
{
    protected ?int $level;

    protected ?int $activity;

    protected ?int $source;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->level = isset($request['level']) ? (int) $request['level'] : null;
        $this->activity = isset($request['activity']) ? (int) $request['activity'] : null;
        $this->source = isset($request['source']) ? (int) $request['source'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getLevel(): ?int
    {
        return $this->level;
    }

    public function getActivity(): ?int
    {
        return $this->activity;
    }

    public function getSource(): ?int
    {
        return $this->source;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }
}
