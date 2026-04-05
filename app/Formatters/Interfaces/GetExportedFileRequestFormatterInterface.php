<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetExportedFileRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getType(): int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
