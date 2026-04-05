<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetListOfBonusesRequestFormatterInterface;

final class GetListOfBonusesRequestFormatter implements GetListOfBonusesRequestFormatterInterface
{
    protected ?int $periodId;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->periodId = isset($request['period_id']) ? (int) $request['period_id'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getPeriodId(): ?int
    {
        return $this->periodId;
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
