<?php

namespace App\Formatters\Interfaces;

interface BrandRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): string;

    public function getSearch(): ?string;

    public function getIsActive(): ?bool;
}
