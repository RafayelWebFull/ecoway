<?php

namespace App\Formatters\Interfaces;

interface UpdatePriorityContactRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
