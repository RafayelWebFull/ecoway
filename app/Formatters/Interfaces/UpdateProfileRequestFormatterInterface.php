<?php

namespace App\Formatters\Interfaces;

interface UpdateProfileRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
