<?php

namespace App\Formatters\Interfaces;

interface GetPagesRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): ?string;

    public function getName(): ?string;
}
