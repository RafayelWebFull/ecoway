<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetExportedFileRequestFormatterInterface;

final class GetExportedFileRequestFormatter implements GetExportedFileRequestFormatterInterface
{
    protected int $type;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->type = (int) $request['type'];
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getType(): int
    {
        return $this->type;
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
