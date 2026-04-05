<?php

namespace App\Formatters;

use App\Formatters\Interfaces\UpdatePriorityContactRequestFormatterInterface;

final class UpdatePriorityContactRequestFormatter implements UpdatePriorityContactRequestFormatterInterface
{
    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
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
