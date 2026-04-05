<?php

namespace App\Formatters;

use App\Formatters\Interfaces\BrandRequestFormatterInterface;

final class BrandRequestFormatter implements BrandRequestFormatterInterface
{
    protected string $languageCode;

    protected ?string $search;

    protected ?bool $isActive;

    public function __invoke(array $request): self
    {
        $this->languageCode = (string) $request['language_code'];
        $this->search = isset($request['search']) ? (string) $request['search'] : null;
        $this->isActive = isset($request['is_active']) ? (bool) $request['is_active'] : null;

        return $this;
    }

    public function getLanguageCode(): string
    {
        return $this->languageCode;
    }

    public function getSearch(): ?string
    {
        return $this->search;
    }

    public function getIsActive(): ?bool
    {
        return $this->isActive;
    }
}
